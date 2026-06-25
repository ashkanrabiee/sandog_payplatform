<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'cycle_id'       => $this->cycle_id,
            'user_id'        => $this->user_id,
            'group_id'       => $this->group_id,
            'amount'         => $this->amount,
            'due_date'       => $this->due_date?->toDateString(),
            'paid_at'        => $this->paid_at?->toIso8601String(),
            'status'         => $this->status->value,
            'status_label'   => $this->status->label(),
            'payment_method' => $this->payment_method?->value,
            'confirmed_by'   => $this->confirmed_by,
            'confirmed_at'   => $this->confirmed_at?->toIso8601String(),
            'notes'          => $this->notes,
        ];
    }
}
