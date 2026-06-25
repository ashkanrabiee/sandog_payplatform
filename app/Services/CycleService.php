<?php

namespace App\Services;

use App\Enums\CycleStatus;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Events\CycleStarted;
use App\Exceptions\CycleException;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CycleService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function startFirstCycle(Group $group): Cycle
    {
        return DB::transaction(function () use ($group): Cycle {
            $group = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($group->status !== GroupStatus::Forming) {
                throw CycleException::notForming();
            }

            $approvedCount = $group->members()
                ->where('status', GroupMemberStatus::Approved->value)
                ->count();

            if ($approvedCount !== $group->capacity) {
                throw CycleException::capacityNotMet($group->capacity, $approvedCount);
            }

            $group->update(['status' => GroupStatus::Active]);

            $cycle = Cycle::create([
                'group_id'     => $group->id,
                'cycle_number' => 1,
                'status'       => CycleStatus::Active,
                'started_at'   => now(),
            ]);

            $this->createPaymentsForCycle($cycle, $group);

            $this->auditService->log('cycle.started', $cycle, null, [
                'cycle_number' => 1,
                'group_id'     => $group->id,
            ]);

            CycleStarted::dispatch($cycle);

            return $cycle;
        });
    }

    public function completeCycle(Cycle $cycle): void
    {
        DB::transaction(function () use ($cycle): void {
            $cycle = Cycle::whereKey($cycle->id)->lockForUpdate()->firstOrFail();

            $unpaid = $cycle->payments()
                ->where('status', '!=', PaymentStatus::Paid->value)
                ->exists();

            if ($unpaid) {
                throw CycleException::paymentsIncomplete();
            }

            if ($cycle->winner_user_id === null) {
                throw CycleException::winnerNotSelected();
            }

            $cycle->update([
                'status'   => CycleStatus::Completed,
                'ended_at' => now(),
            ]);

            $this->auditService->log('cycle.completed', $cycle, null, [
                'cycle_number' => $cycle->cycle_number,
            ]);

            $group = $cycle->group;

            // Have all approved members won at least once?
            $memberCount = $group->members()
                ->where('status', GroupMemberStatus::Approved->value)
                ->count();

            $distinctWinners = Cycle::where('group_id', $group->id)
                ->whereNotNull('winner_user_id')
                ->distinct('winner_user_id')
                ->count('winner_user_id');

            if ($distinctWinners >= $memberCount) {
                $group->update(['status' => GroupStatus::Completed]);
                $this->auditService->log('group.completed', $group, null, [
                    'cycles' => $cycle->cycle_number,
                ]);
            } else {
                $this->startNextCycle($group);
            }
        });
    }

    public function startNextCycle(Group $group): Cycle
    {
        return DB::transaction(function () use ($group): Cycle {
            $nextNumber = (int) Cycle::where('group_id', $group->id)->max('cycle_number') + 1;

            $cycle = Cycle::create([
                'group_id'     => $group->id,
                'cycle_number' => $nextNumber,
                'status'       => CycleStatus::Active,
                'started_at'   => now(),
            ]);

            $this->createPaymentsForCycle($cycle, $group);

            $this->auditService->log('cycle.started', $cycle, null, [
                'cycle_number' => $nextNumber,
                'group_id'     => $group->id,
            ]);

            CycleStarted::dispatch($cycle);

            return $cycle;
        });
    }

    /**
     * Members who have NOT won any previous cycle and have no overdue payment
     * in the current cycle.
     *
     * @return Collection<int, \App\Models\User>
     */
    public function getEligibleWinners(Cycle $cycle): Collection
    {
        $group = $cycle->group;

        $previousWinnerIds = Cycle::where('group_id', $group->id)
            ->whereNotNull('winner_user_id')
            ->pluck('winner_user_id')
            ->all();

        $overdueUserIds = $cycle->payments()
            ->where('status', PaymentStatus::Overdue->value)
            ->pluck('user_id')
            ->all();

        $excluded = array_unique([...$previousWinnerIds, ...$overdueUserIds]);

        return $group->members()
            ->where('status', GroupMemberStatus::Approved->value)
            ->whereNotIn('user_id', $excluded)
            ->with('user')
            ->get()
            ->map(fn ($member) => $member->user);
    }

    private function createPaymentsForCycle(Cycle $cycle, Group $group): void
    {
        $dueDays = (int) config('rosca.payment_due_days', 30);
        $dueDate = now()->addDays($dueDays);

        $members = $group->members()
            ->where('status', GroupMemberStatus::Approved->value)
            ->get();

        foreach ($members as $member) {
            Payment::create([
                'cycle_id'        => $cycle->id,
                'user_id'         => $member->user_id,
                'group_id'        => $group->id,
                'amount'          => $group->monthly_contribution,
                'due_date'        => $dueDate,
                'status'          => PaymentStatus::Pending,
                'idempotency_key' => (string) Str::uuid(),
            ]);
        }
    }
}
