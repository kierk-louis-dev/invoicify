<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->number,              // INV-00012 (display id) 
            'dbId' => $this->id,
            'planId' => $this->installment_plan_id,
            'installment' => $this->sequence,
            'period' => $this->due_date->format('F Y'),
            'amount' => $this->amount,
            'lateFee' => $this->late_fee,
            'paidAmount' => $this->paid_amount,
            'remaining' => $this->remaining,
            'dueDate' => $this->due_date->toDateString(),
            'paidAt' => $this->paid_at?->toDateString(),
            'status' => $this->status,
            'clientId' => $this->client_id,
            'clientName' => $this->whenLoaded('client', fn () => $this->client?->name),
            'clientEmail' => $this->whenLoaded('client', fn () => $this->client?->email),
            'clientPhone' => $this->whenLoaded('client', fn () => $this->client?->phone),
            'propertyName' => $this->when(
                $this->relationLoaded('plan') && $this->plan?->relationLoaded('property'),
                fn () => $this->plan->property?->name
            ),
            'propertyType' => $this->when(
                $this->relationLoaded('plan') && $this->plan?->relationLoaded('property'),
                fn () => $this->plan->property?->type
            ),
            'termMonths' => $this->whenLoaded('plan', fn () => $this->plan?->term_months),
            'reminderSentAt' => $this->reminder_sent_at?->toIso8601String(),
            'overdueNoticeSentAt' => $this->overdue_notice_sent_at?->toIso8601String(),
            'payments' => $this->whenLoaded('allocations', fn () => $this->allocations
                ->filter(fn ($a) => $a->payment !== null)
                ->sortByDesc(fn ($a) => $a->payment->paid_at->timestamp * 1000000 + $a->payment->id)
                ->map(fn ($a) => [
                    'id' => $a->payment->id,
                    'receiptNumber' => $a->payment->receipt_number,
                    'date' => $a->payment->paid_at->toDateString(),
                    'amount' => $a->payment->amount,
                    'appliedAmount' => $a->amount,
                    'mode' => $a->payment->mode,
                    'reference' => $a->payment->reference,
                    'type' => $a->payment->type,
                    'recordedBy' => $a->payment->recorder?->name,
                ])
                ->values()),
        ];
    }
}
