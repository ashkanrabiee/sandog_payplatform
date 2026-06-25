<?php

namespace App\Http\Resources;

use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WalletTransaction
 */
class WalletTransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'user_id'        => $this->user_id,
            'group_id'       => $this->group_id,
            'type'           => $this->type->value,
            'type_label'     => $this->type->label(),
            'amount'         => $this->amount,
            'direction'      => $this->direction->value,
            'balance_after'  => $this->balance_after,
            'description'    => $this->description,
            'reference_type' => $this->reference_type,
            'reference_id'   => $this->reference_id,
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}
