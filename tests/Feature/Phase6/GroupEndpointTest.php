<?php

use App\Enums\GroupMemberStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists groups for authenticated users', function (): void {
    Group::factory()->count(3)->create();
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/groups')
        ->assertStatus(200)
        ->assertJsonPath('success', true);
});

it('allows super_admin to create a group with correct loan_amount', function (): void {
    $admin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/groups', [
        'name'                 => 'صندوق خانواده',
        'capacity'             => 4,
        'monthly_contribution' => 1000000,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.loan_amount', '4000000.00');
});

it('forbids non-super-admin from creating a group', function (): void {
    $member = User::factory()->create();

    $this->actingAs($member, 'sanctum')
        ->postJson('/api/v1/groups', [
            'name'                 => 'x',
            'capacity'             => 3,
            'monthly_contribution' => 1000,
        ])
        ->assertStatus(403);
});

it('validates group creation input', function (): void {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/groups', ['name' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'capacity', 'monthly_contribution']);
});

it('lets a user request to join a forming group', function (): void {
    $group = Group::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson("/api/v1/groups/{$group->id}/members")
        ->assertStatus(201);

    $this->assertDatabaseHas('group_members', [
        'group_id' => $group->id,
        'user_id'  => $user->id,
        'status'   => GroupMemberStatus::Pending->value,
    ]);
});

it('lets the group admin approve a member', function (): void {
    $admin = User::factory()->groupAdmin()->create();
    $group = Group::factory()->create(['created_by' => $admin->id]);
    $applicant = User::factory()->create();
    GroupMember::factory()->create([
        'group_id' => $group->id,
        'user_id'  => $applicant->id,
        'status'   => GroupMemberStatus::Pending,
    ]);

    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/v1/groups/{$group->id}/members/{$applicant->id}", ['action' => 'approve'])
        ->assertStatus(200)
        ->assertJsonPath('data.status', GroupMemberStatus::Approved->value);
});

it('forbids a non-admin from approving members', function (): void {
    $group = Group::factory()->create();
    $stranger = User::factory()->create();
    $applicant = User::factory()->create();
    GroupMember::factory()->create([
        'group_id' => $group->id,
        'user_id'  => $applicant->id,
    ]);

    $this->actingAs($stranger, 'sanctum')
        ->putJson("/api/v1/groups/{$group->id}/members/{$applicant->id}", ['action' => 'approve'])
        ->assertStatus(403);
});
