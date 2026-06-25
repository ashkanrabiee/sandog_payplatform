<?php

use App\Enums\GroupMemberStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function formingGroupWithAdmin(int $capacity = 3): array
{
    $admin = User::factory()->groupAdmin()->create();
    $group = Group::factory()->withContribution($capacity, 1000000)->create(['created_by' => $admin->id]);

    User::factory()->count($capacity)->create()->each(function (User $u) use ($group): void {
        GroupMember::factory()->approved()->create(['group_id' => $group->id, 'user_id' => $u->id]);
    });

    return [$group->fresh(), $admin];
}

it('lets the group admin start the first cycle', function (): void {
    [$group, $admin] = formingGroupWithAdmin(3);

    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/v1/groups/{$group->id}/cycles/start")
        ->assertStatus(201)
        ->assertJsonPath('data.cycle_number', 1);

    $this->assertDatabaseCount('payments', 3);
});

it('runs lottery via endpoint and announces a winner', function (): void {
    [$group, $admin] = formingGroupWithAdmin(3);
    $this->actingAs($admin, 'sanctum')->postJson("/api/v1/groups/{$group->id}/cycles/start");
    $cycle = $group->cycles()->first();

    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/v1/cycles/{$cycle->id}/winner/lottery")
        ->assertStatus(200)
        ->assertJsonStructure(['data' => ['cycle', 'winner']]);
});

it('lets a member pay their own payment', function (): void {
    [$group, $admin] = formingGroupWithAdmin(3);
    $this->actingAs($admin, 'sanctum')->postJson("/api/v1/groups/{$group->id}/cycles/start");
    $payment = Payment::first();

    $this->actingAs($payment->user, 'sanctum')
        ->postJson("/api/v1/payments/{$payment->id}/pay", [])
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'paid');
});

it('forbids a member from paying another member payment', function (): void {
    [$group, $admin] = formingGroupWithAdmin(3);
    $this->actingAs($admin, 'sanctum')->postJson("/api/v1/groups/{$group->id}/cycles/start");
    $payment = Payment::first();
    $other = User::factory()->create();

    $this->actingAs($other, 'sanctum')
        ->postJson("/api/v1/payments/{$payment->id}/pay", [])
        ->assertStatus(403);
});

it('returns the wallet balance for the owner only', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/wallet/balance')
        ->assertStatus(200)
        ->assertJsonPath('data.balance', 0);
});

it('blocks non-super-admin from admin analytics', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/admin/analytics/overview')
        ->assertStatus(403);
});

it('returns analytics overview for super_admin', function (): void {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/admin/analytics/overview')
        ->assertStatus(200)
        ->assertJsonStructure(['data' => ['total_groups', 'total_users', 'total_loans']]);
});
