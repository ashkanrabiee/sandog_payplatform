<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cycle_id'        => Cycle::factory(),
            'user_id'         => User::factory(),
            'group_id'        => Group::factory(),
            'amount'          => 1000000,
            'due_date'        => now()->addDays(30),
            'status'          => PaymentStatus::Pending,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'  => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'   => PaymentStatus::Overdue,
            'due_date' => now()->subDay(),
        ]);
    }
}
