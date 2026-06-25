<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps a plain analytics array for the admin dashboard.
 */
class GroupAnalyticsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_groups'        => $this->resource['total_groups'],
            'active_groups'       => $this->resource['active_groups'],
            'completed_groups'    => $this->resource['completed_groups'],
            'total_users'         => $this->resource['total_users'],
            'total_payments'      => $this->resource['total_payments'],
            'paid_payments'       => $this->resource['paid_payments'],
            'overdue_payments'    => $this->resource['overdue_payments'],
            'total_contributions' => $this->resource['total_contributions'],
            'total_loans'         => $this->resource['total_loans'],
        ];
    }
}
