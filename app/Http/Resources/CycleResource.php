<?php

namespace App\Http\Resources;

use App\Models\Cycle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cycle
 */
class CycleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                      => $this->id,
            'group_id'                => $this->group_id,
            'cycle_number'            => $this->cycle_number,
            'status'                  => $this->status->value,
            'status_label'            => $this->status->label(),
            'started_at'              => $this->started_at?->toIso8601String(),
            'ended_at'                => $this->ended_at?->toIso8601String(),
            'winner_user_id'          => $this->winner_user_id,
            'winner'                  => new UserResource($this->whenLoaded('winner')),
            'winner_selected_at'      => $this->winner_selected_at?->toIso8601String(),
            'winner_selection_method' => $this->winner_selection_method?->value,
        ];
    }
}
