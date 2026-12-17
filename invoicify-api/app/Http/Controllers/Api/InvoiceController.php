<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\NotificationLogResource;
use App\Models\Invoice;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /** GET /api/invoices?status=Overdue|Due Soon|Upcoming|Paid */
    public function index(Request $request)
    {
        $invoices = Invoice::with('client')
            ->whereHas('client') // hides invoices of archived clients
            ->when($request->query('status'), function ($query, $status) {
                match ($status) {
                    'Overdue' => $query->overdue(),
                    'Due Soon' => $query->dueSoon(),
                    'Upcoming' => $query->upcoming(),
                    'Paid' => $query->paid(),
                    default => null,
                };
            })
            // Unpaid first, soonest due first; paid history after.
            ->orderByRaw('(paid_amount >= amount + late_fee) asc')
            ->orderBy('due_date')
            ->limit(1000)
            ->get();

        return InvoiceResource::collection($invoices);
    }

    /** GET /api/invoices/{invoice} — full invoice details and payment allocations. */
    public function show(Invoice $invoice): InvoiceResource
    {
        $invoice->load(['client', 'plan.property', 'allocations.payment.recorder']);

        return new InvoiceResource($invoice);
    }

    /** POST /api/invoices/{invoice}/notify  (body: kind = overdue | reminder) */
    public function notify(Request $request, Invoice $invoice, NotificationService $notifications): JsonResponse
    {
        $invoice->loadMissing('client.property');

        if (! $invoice->client) {
            return response()->json(['message' => 'This invoice has no client.'], 422);
        }

        if ($invoice->remaining <= 0) {
            return response()->json(['message' => 'This invoice is already paid.'], 422);
        }

        $log = $request->input('kind') === 'overdue'
            ? $notifications->sendOverdueNotice($invoice)
            : $notifications->sendDueSoonReminder($invoice);

        if ($log->status === 'Failed') {
            return response()->json(['message' => $log->error ?: 'The email could not be sent.'], 422);
        }

        return (new NotificationLogResource($log->load('client')))->response()->setStatusCode(201);
    }
}