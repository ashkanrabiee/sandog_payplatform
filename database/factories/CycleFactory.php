<?php

namespace Database\Factories;

use App\Enums\CycleStatus;
use App\Models\Cycle;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cycle>
 */
class CycleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id'     => Group::factory(),
            'cycle_number' => 1,
            'status'       => CycleStatus::Pending,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'     => CycleStatus::Active,
            'started_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'     => CycleStatus::Completed,
            'started_at' => now()->subMonth(),
            'ended_at'   => now(),
        ]);
    }
}
