<?php

namespace Database\Factories;

use App\Enums\GroupMemberStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupMember>
 */
class GroupMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id'  => Group::factory(),
            'user_id'   => User::factory(),
            'status'    => GroupMemberStatus::Pending,
            'joined_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'      => GroupMemberStatus::Approved,
            'approved_at' => now(),
            'approved_by' => User::factory()->groupAdmin(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => ['status' => GroupMemberStatus::Rejected]);
    }
}
