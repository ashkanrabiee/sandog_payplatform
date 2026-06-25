<?php

namespace Database\Factories;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'       => User::factory(),
            'group_id'      => null,
            'type'          => TransactionType::ContributionPayment,
            'amount'        => 1000000,
            'direction'     => TransactionDirection::Debit,
            'balance_after' => 0,
            'description'   => fake()->sentence(),
            'created_by'    => User::factory(),
        ];
    }

    public function credit(): static
    {
        return $this->state(fn (array $attributes) => ['direction' => TransactionDirection::Credit]);
    }

    public function loanReceived(): static
    {
        return $this->state(fn (array $attributes) => [
            'type'      => TransactionType::LoanReceived,
            'direction' => TransactionDirection::Credit,
        ]);
    }
}
