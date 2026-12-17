<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;

/** Client + full invoice schedule + payment history (profile pages and the client portal). */
class ClientDetailResource extends ClientResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('plans.property');

        // Unpaid invoices first (soonest due first), then paid ones (most recent first).
        $invoices = $this->invoices->sort(function (Invoice $a, Invoice $b) {
            if ($a->isPaid() !== $b->isPaid()) {
                return $a->isPaid() ? 1 : -1;
            }

            return $a->isPaid() ? $b->due_date <=> $a->due_date : $a->due_date <=> $b->due_date;
        })->values();

        $payments = $this->payments
            ->sortByDesc(fn ($p) => $p->paid_at->timestamp * 1000000 + $p->id)
            ->values();

        $byPlan = $this->invoices->groupBy('installment_plan_id');

        // One entry per property the client is paying for (each has its own plan and invoices).
        $properties = $this->plans->map(function ($plan) use ($byPlan) {
            $planInvoices = $byPlan->get($plan->id, collect());

            return [
                'id' => $plan->property?->id,
                'planId' => $plan->id,
                'name' => $plan->property?->name,
                'type' => $plan->property?->type,
                'totalPrice' => (float) $plan->property?->total_price,
                'latitude' => $plan->property?->latitude,
                'longitude' => $plan->property?->longitude,
                'address' => $plan->property?->address,
                'locationNotes' => $plan->property?->location_notes,
                'monthly' => (float) $plan->monthly_amount,
                'termMonths' => $plan->term_months,
                'startDate' => $plan->first_due_date->toDateString(),
                'paidInstallments' => $planInvoices->filter(fn (Invoice $i) => $i->isPaid())->count(),
                'balance' => round($planInvoices->sum(fn (Invoice $i) => $i->remaining), 2),
                'nextDueDate' => $planInvoices->first(fn (Invoice $i) => ! $i->isPaid())?->due_date?->toDateString(),
            ];
        })->values();

        return array_merge(parent::toArray($request), [
            'properties' => $properties,
            'invoices' => InvoiceResource::collection($invoices)->resolve($request),
            'payments' => PaymentResource::collection($payments)->resolve($request),
        ]);
    }
}
