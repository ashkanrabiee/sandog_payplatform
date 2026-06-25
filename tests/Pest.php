<?php

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * Build a forming group with exactly `capacity` approved members.
 */
function makeFormingGroup(int $capacity = 3, float $contribution = 1000000): Group
{
    $group = Group::factory()->withContribution($capacity, $contribution)->create();

    User::factory()->count($capacity)->create()->each(function (User $user) use ($group): void {
        GroupMember::factory()->approved()->create([
            'group_id' => $group->id,
            'user_id'  => $user->id,
        ]);
    });

    return $group->fresh();
}
