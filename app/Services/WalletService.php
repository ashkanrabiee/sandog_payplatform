<?php

namespace App\Services;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Group;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class WalletService
{
    /**
     * Record an immutable ledger entry. balance_after is a calculated snapshot.
     */
    public function recordTransaction(
        User $user,
        TransactionType $type,
        TransactionDirection $direction,
        float $amount,
        Model $reference,
        string $description,
        User $actor
    ): WalletTransaction {
        return DB::transaction(function () use ($user, $type, $direction, $amount, $reference, $description, $actor): WalletTransaction {
            // Lock the user's latest ledger row to compute a consistent balance.
            $lastBalance = (float) WalletTransaction::where('user_id', $user->id)
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('balance_after') ?? 0.0;

            $delta = $direction === TransactionDirection::Credit ? $amount : -$amount;
            $balanceAfter = $lastBalance + $delta;

            return WalletTransaction::create([
                'user_id'        => $user->id,
                'group_id'       => $reference instanceof Group ? $reference->id : ($reference->group_id ?? null),
                'type'           => $type,
                'amount'         => $amount,
                'direction'      => $direction,
                'balance_after'  => $balanceAfter,
                'reference_id'   => $reference->getKey(),
                'reference_type' => $reference::class,
                'description'    => $description,
                'created_by'     => $actor->id,
            ]);
        });
    }

    /**
     * Balance is NEVER stored — always derived from the ledger.
     */
    public function getBalance(User $user, ?Group $group = null): float
    {
        $query = WalletTransaction::where('user_id', $user->id);

        if ($group !== null) {
            $query->where('group_id', $group->id);
        }

        $credits = (float) (clone $query)->where('direction', TransactionDirection::Credit->value)->sum('amount');
        $debits = (float) (clone $query)->where('direction', TransactionDirection::Debit->value)->sum('amount');

        return $credits - $debits;
    }

    /**
     * @return LengthAwarePaginator<WalletTransaction>
     */
    public function getLedger(User $user, ?Group $group = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = WalletTransaction::where('user_id', $user->id)->orderByDesc('id');

        if ($group !== null) {
            $query->where('group_id', $group->id);
        }

        return $query->paginate($perPage);
    }
}
