<?php

namespace App\Services;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Exceptions\RoscaException;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Notifications\MemberApprovedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GroupService
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Group
    {
        return DB::transaction(function () use ($data, $actor): Group {
            $capacity = (int) $data['capacity'];
            $contribution = (float) $data['monthly_contribution'];

            $group = Group::create([
                'name'                 => $data['name'],
                'slug'                 => Str::slug($data['name']).'-'.Str::random(6),
                'description'          => $data['description'] ?? null,
                'capacity'             => $capacity,
                'monthly_contribution' => $contribution,
                // Business invariant: loan_amount = capacity × monthly_contribution.
                'loan_amount'          => $capacity * $contribution,
                'status'               => GroupStatus::Forming,
                'created_by'           => $actor->id,
            ]);

            $this->auditService->log('group.created', $group, $actor, [
                'capacity'     => $capacity,
                'contribution' => $contribution,
            ]);

            return $group;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Group $group, array $data, User $actor): Group
    {
        return DB::transaction(function () use ($group, $data, $actor): Group {
            $old = $group->only(['name', 'description', 'capacity', 'monthly_contribution']);

            // Capacity is immutable once the group has left the forming stage.
            if ($group->status !== GroupStatus::Forming) {
                unset($data['capacity'], $data['monthly_contribution']);
            }

            $group->fill($data);

            if (isset($data['capacity']) || isset($data['monthly_contribution'])) {
                $group->loan_amount = $group->capacity * (float) $group->monthly_contribution;
            }

            $group->save();

            $this->auditService->log('group.updated', $group, $actor, [], $old, $group->only(array_keys($old)));

            return $group;
        });
    }

    public function requestJoin(Group $group, User $user): GroupMember
    {
        if ($group->status !== GroupStatus::Forming) {
            throw new RoscaException('این گروه دیگر عضو نمی‌پذیرد.', 'GROUP_NOT_ACCEPTING_MEMBERS', 422);
        }

        $existing = GroupMember::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null) {
            throw new RoscaException('شما قبلاً برای این گروه درخواست داده‌اید.', 'ALREADY_REQUESTED', 409);
        }

        return DB::transaction(function () use ($group, $user): GroupMember {
            $member = GroupMember::create([
                'group_id'  => $group->id,
                'user_id'   => $user->id,
                'status'    => GroupMemberStatus::Pending,
                'joined_at' => now(),
            ]);

            $this->auditService->log('member.requested', $member, $user, [
                'group_id' => $group->id,
            ]);

            return $member;
        });
    }

    public function decideMembership(Group $group, User $member, bool $approve, User $admin): GroupMember
    {
        return DB::transaction(function () use ($group, $member, $approve, $admin): GroupMember {
            $record = GroupMember::where('group_id', $group->id)
                ->where('user_id', $member->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approve) {
                $approvedCount = $group->members()
                    ->where('status', GroupMemberStatus::Approved->value)
                    ->count();

                if ($approvedCount >= $group->capacity) {
                    throw new RoscaException('ظرفیت گروه تکمیل است.', 'GROUP_CAPACITY_FULL', 422);
                }

                $record->update([
                    'status'      => GroupMemberStatus::Approved,
                    'approved_at' => now(),
                    'approved_by' => $admin->id,
                ]);

                $this->auditService->log('member.approved', $record, $admin, ['group_id' => $group->id]);
                $member->notify(new MemberApprovedNotification($group));
            } else {
                $record->update(['status' => GroupMemberStatus::Rejected]);
                $this->auditService->log('member.rejected', $record, $admin, ['group_id' => $group->id]);
            }

            return $record;
        });
    }
}
