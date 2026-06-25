<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows only super_admin to create groups', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $member = User::factory()->create();

    expect($superAdmin->can('create', Group::class))->toBeTrue()
        ->and($member->can('create', Group::class))->toBeFalse();
});

it('allows super_admin to update any group', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $group = Group::factory()->create();

    expect($superAdmin->can('update', $group))->toBeTrue();
});

it('allows group admin to manage their own group only', function (): void {
    $admin = User::factory()->groupAdmin()->create();
    $ownGroup = Group::factory()->create(['created_by' => $admin->id]);
    $otherGroup = Group::factory()->create();

    expect($admin->can('manageMembers', $ownGroup))->toBeTrue()
        ->and($admin->can('manageMembers', $otherGroup))->toBeFalse();
});

it('lets any authenticated user view groups', function (): void {
    $member = User::factory()->create();
    $group = Group::factory()->create();

    expect($member->can('view', $group))->toBeTrue();
});
