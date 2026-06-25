<?php

namespace App\Http\Resources;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Group
 */
class GroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'slug'                 => $this->slug,
            'description'          => $this->description,
            'capacity'             => $this->capacity,
            'monthly_contribution' => $this->monthly_contribution,
            'loan_amount'          => $this->loan_amount,
            'status'               => $this->status->value,
            'status_label'         => $this->status->label(),
            'created_by'           => $this->created_by,
            'members_count'        => $this->whenCounted('members'),
            'created_at'           => $this->created_at?->toIso8601String(),
        ];
    }
}
