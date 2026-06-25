<?php

namespace App\Services;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Enums\WinnerSelectionMethod;
use App\Events\WinnerSelected;
use App\Exceptions\LotteryException;
use App\Exceptions\WinnerAlreadySelectedException;
use App\Models\Cycle;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LotteryService
{
    public function __construct(
        private readonly CycleService $cycleService,
        private readonly WalletService $walletService,
        private readonly AuditService $auditService,
    ) {}

    public function runLottery(Cycle $cycle, User $admin): User
    {
        return DB::transaction(function () use ($cycle, $admin): User {
            // Pessimistic lock on the cycle row to prevent race conditions.
            $cycle = Cycle::whereKey($cycle->id)->lockForUpdate()->firstOrFail();

            $this->assertWinnerNotSelected($cycle);

            $eligible = $this->cycleService->getEligibleWinners($cycle);

            if ($eligible->isEmpty()) {
                throw LotteryException::noEligibleWinners();
            }

            // Cryptographically secure selection — NOT array_rand().
            $winner = $eligible->values()[random_int(0, $eligible->count() - 1)];

            $this->recordWinner($cycle, $winner, $admin, WinnerSelectionMethod::Lottery);

            return $winner;
        });
    }

    public function manualSelectWinner(Cycle $cycle, User $winner, User $admin): User
    {
        return DB::transaction(function () use ($cycle, $winner, $admin): User {
            $cycle = Cycle::whereKey($cycle->id)->lockForUpdate()->firstOrFail();

            $this->assertWinnerNotSelected($cycle);

            $eligible = $this->cycleService->getEligibleWinners($cycle);

            if (! $eligible->contains('id', $winner->id)) {
                throw LotteryException::winnerNotEligible();
            }

            $this->recordWinner($cycle, $winner, $admin, WinnerSelectionMethod::Manual);

            return $winner;
        });
    }

    private function assertWinnerNotSelected(Cycle $cycle): void
    {
        if ($cycle->winner_user_id !== null) {
            throw new WinnerAlreadySelectedException();
        }
    }

    private function recordWinner(Cycle $cycle, User $winner, User $admin, WinnerSelectionMethod $method): void
    {
        $cycle->update([
            'winner_user_id'          => $winner->id,
            'winner_selected_at'      => now(),
            'winner_selection_method' => $method,
        ]);

        // Winner receives the pooled loan as a wallet credit.
        $this->walletService->recordTransaction(
            user: $winner,
            type: TransactionType::LoanReceived,
            direction: TransactionDirection::Credit,
            amount: (float) $cycle->group->loan_amount,
            reference: $cycle,
            description: "دریافت وام دوره {$cycle->cycle_number} گروه {$cycle->group->name}",
            actor: $admin,
        );

        $action = $method === WinnerSelectionMethod::Lottery ? 'winner.selected' : 'winner.manual_set';

        $this->auditService->log($action, $cycle, $admin, [
            'winner_user_id' => $winner->id,
            'method'         => $method->value,
            'loan_amount'    => $cycle->group->loan_amount,
        ], null, [
            'winner_user_id'          => $winner->id,
            'winner_selection_method' => $method->value,
        ]);

        WinnerSelected::dispatch($cycle, $winner);
    }
}
