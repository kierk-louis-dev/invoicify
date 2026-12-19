<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientDetailResource;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\ClientOnboardingService;
use App\Services\InvoiceScheduleService;
use App\Services\NotificationService;
use App\Services\TemporaryPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    /**
     * GET /api/clients?q=maria&status=Overdue,Due Soon&archived=1
     * `archived=1` lists archived (soft-deleted) clients instead of active ones.
     */
    public function index(Request $request)
    {
        $query = Client::with(['property', 'plan', 'invoices']);

        if ($request->boolean('archived')) {
            $query->onlyTrashed();
        }

        $clients = $query
            ->when($request->query('q'), function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereHas('property', fn ($p) => $p->where('name', 'like', "%{$q}%"));
                });
            })
            ->orderBy('name')
            ->get();

        // Status is derived from invoice dates, so filter after loading.
        if ($statuses = $request->query('status')) {
            $wanted = array_map('trim', explode(',', $statuses));
            $clients = $clients->whereIn('status', $wanted)->values();
        }

        return ClientResource::collection($clients);
    }

    /**
     * POST /api/clients creates the client, property, installment plan, invoice schedule and portal login,
     * then emails the client their sign-in details. If the email can't be sent, the temporary password is
     * returned once so staff can hand it over; otherwise it is never exposed.
     */
    public function store(Request $request, ClientOnboardingService $onboarding, NotificationService $notifications): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            // First + last name (middle optional). A single `name` is still accepted for older callers.
            'first_name' => ['required_without:name', 'nullable', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'last_name' => ['required_without:name', 'nullable', 'string', 'max:60'],
            'name' => ['required_without_all:first_name,last_name', 'nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('clients', 'email'), Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'property_name' => ['required', 'string', 'max:160'],
            'property_type' => ['required', 'string', 'max:80'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'monthly_amount' => ['required', 'numeric', 'min:1'],
            'term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'first_due_date' => ['required', 'date'],
            // Optional map pin
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'location_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        [$client, $temporaryPassword] = $onboarding->create($data);

        $client->load(['property', 'plan', 'invoices', 'payments']);

        $welcome = $notifications->sendClientWelcome($client, $temporaryPassword);
        $sent = $welcome->status === 'Sent';

        return (new ClientDetailResource($client))
            ->additional([
                'welcomeEmail' => ['sent' => $sent, 'error' => $sent ? null : $welcome->error],
                'temporaryPassword' => $sent ? null : $temporaryPassword,
            ])
            ->response()
            ->setStatusCode(201);
    }

    /** POST /api/clients/{client}/properties add another property (with its own plan and invoices) to this client. */
    public function addProperty(Request $request, Client $client, ClientOnboardingService $onboarding): JsonResponse
    {
        $data = $request->validate([
            'property_name' => ['required', 'string', 'max:160'],
            'property_type' => ['required', 'string', 'max:80'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'monthly_amount' => ['required', 'numeric', 'min:1'],
            'term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'first_due_date' => ['required', 'date'],
            // Optional map pin
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'location_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $onboarding->addProperty($client, $data);

        return $this->show($client->refresh())->response()->setStatusCode(201);
    }

    /** GET /api/clients/{client}/history one newest-first timeline of everything that happened for this client. */
    public function history(Client $client): JsonResponse
    {
        $client->load(['plans.property', 'payments']);

        $events = collect([[
            'type' => 'client',
            'title' => 'Client added',
            'detail' => null,
            'date' => $client->created_at->toIso8601String(),
        ]]);

        foreach ($client->plans as $plan) {
            $events->push([
                'type' => 'property',
                'title' => 'Property added: '.($plan->property?->name ?? 'Property'),
                'detail' => '₱'.number_format($plan->monthly_amount, 2).' a month for '.$plan->term_months.' months',
                'date' => $plan->created_at->toIso8601String(),
            ]);
        }

        foreach ($client->payments as $payment) {
            $events->push([
                'type' => 'payment',
                'title' => 'Payment received: ₱'.number_format($payment->amount, 2),
                'detail' => trim($payment->mode.' · '.$payment->receipt_number, ' ·'),
                'date' => $payment->paid_at->toIso8601String(),
            ]);
        }

        NotificationLog::where('client_id', $client->id)->latest()->limit(200)->get()
            ->each(fn ($log) => $events->push([
                'type' => 'notification',
                'title' => $log->type,
                'detail' => $log->subject.($log->status !== 'Sent' ? " ({$log->status})" : ''),
                'date' => $log->created_at->toIso8601String(),
            ]));

        return response()->json([
            'data' => $events->sortByDesc(fn ($e) => strtotime($e['date']))->values(),
        ]);
    }

    /** POST /api/clients/{client}/reset-password new one-time temporary password for the client's portal login. */
    public function resetPassword(Client $client, TemporaryPasswordService $passwords): JsonResponse
    {
        $user = User::where('client_id', $client->id)->where('role', User::ROLE_CLIENT)->first();
        abort_unless($user, 404, 'This client has no portal login.');

        return response()->json([
            'email' => $user->email,
            'temporaryPassword' => $passwords->reset($user),
        ]);
    }

    public function show(Client $client): ClientDetailResource
    {
        $client->load(['property', 'plan', 'invoices', 'payments.allocations.invoice', 'payments.recorder']);

        return new ClientDetailResource($client);
    }

    public function update(Request $request, Client $client, InvoiceScheduleService $schedule): ClientDetailResource
    {
        $user = $client->user;

        if ($request->has('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }

        $data = $request->validate([
            'first_name' => ['sometimes', 'required', 'string', 'max:60'],
            'middle_name' => ['sometimes', 'nullable', 'string', 'max:60'],
            'last_name' => ['sometimes', 'required', 'string', 'max:60'],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => [
                'sometimes', 'required', 'email', 'max:190',
                Rule::unique('clients', 'email')->ignore($client->id),
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'property_name' => ['sometimes', 'required', 'string', 'max:160'],
            'property_type' => ['sometimes', 'required', 'string', 'max:80'],
            'total_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'monthly_amount' => ['sometimes', 'required', 'numeric', 'min:1'],
            'term_months' => ['sometimes', 'required', 'integer', 'min:1', 'max:120'],
            // Optional map pin
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'location_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data, $client, $user, $schedule) {
            $client->update(collect($data)->only(['name', 'first_name', 'middle_name', 'last_name', 'email', 'phone'])->all());

            if ($user) {
                // The login's name follows the client's combined name; the model has just rebuilt it.
                $userFields = collect($data)->only(['email'])->all();
                if (collect($data)->hasAny(['name', 'first_name', 'middle_name', 'last_name'])) {
                    $userFields['name'] = $client->name;
                }
                $user->update($userFields);
            }

            $propertyFields = array_filter([
                'name' => $data['property_name'] ?? null,
                'type' => $data['property_type'] ?? null,
                'total_price' => $data['total_price'] ?? null,
            ], fn ($v) => $v !== null);

            // Map pin fields may be sent as null on purpose (to remove the pin), so check the key, not the value.
            foreach (['latitude', 'longitude', 'address', 'location_notes'] as $locationField) {
                if (array_key_exists($locationField, $data)) {
                    $propertyFields[$locationField] = $data[$locationField];
                }
            }

            if ($propertyFields && $client->property) {
                $client->property->update($propertyFields);
            }

            // Monthly amount / term live on the installment plan; rebuild the unpaid part of the schedule if they changed.
            if ($plan = $client->plan) {
                $monthly = (float) ($data['monthly_amount'] ?? $plan->monthly_amount);
                $term = (int) ($data['term_months'] ?? $plan->term_months);

                if (abs($monthly - (float) $plan->monthly_amount) > 0.004 || $term !== (int) $plan->term_months) {
                    $schedule->reschedule($plan, round($monthly, 2), $term);
                }
            }
        });

        return $this->show($client->refresh());
    }

    /** "Archive": keeps all history but hides the client and disables their portal login. Reversible via restore(). */
    public function destroy(Client $client): Response
    {
        $client->load('invoices');

        if ($client->balance > 0) {
            abort(422, "Clients with an outstanding balance can't be archived.");
        }

        DB::transaction(function () use ($client) {
            if ($user = $client->user) {
                $user->tokens()->delete();
                $user->update(['is_active' => false]);
            }
            $client->delete();
        });

        return response()->noContent();
    }

    /** POST /api/clients/{id}/restore bring an archived client (and their portal login) back. */
    public function restore(int $id): ClientResource
    {
        $client = Client::onlyTrashed()->findOrFail($id);

        DB::transaction(function () use ($client) {
            $client->restore();
            $client->user?->update(['is_active' => true]);
        });

        return new ClientResource($client->fresh(['property', 'plan', 'invoices']));
    }

    /** DELETE /api/clients/{id}/permanent owner only; only works on archived clients and erases their invoices and payments. */
    public function forceDelete(int $id): Response
    {
        $client = Client::onlyTrashed()->findOrFail($id);

        DB::transaction(function () use ($client) {
            User::where('client_id', $client->id)->get()->each(function (User $user) {
                $user->tokens()->delete();
                $user->delete();
            });

            $client->forceDelete(); // property, plan, invoices, payments and notification logs cascade
        });

        return response()->noContent();
    }
}
