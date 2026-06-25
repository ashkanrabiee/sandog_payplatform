<?php

namespace Database\Factories;

use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    public function definition(): array
    {
        $capacity = fake()->numberBetween(3, 12);
        $contribution = fake()->randomElement([1000000, 2000000, 5000000]);

        $name = fake()->unique()->words(2, true);

        return [
            'name'                 => $name,
            'slug'                 => Str::slug($name).'-'.Str::random(6),
            'description'          => fake()->sentence(),
            'capacity'             => $capacity,
            'monthly_contribution' => $contribution,
            'loan_amount'          => $capacity * $contribution,
            'status'               => GroupStatus::Forming,
            'created_by'           => User::factory(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => ['status' => GroupStatus::Active]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => GroupStatus::Completed]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function withContribution(int $capacity, float $contribution): static
    {
        return $this->state(fn (array $attributes) => [
            'capacity'             => $capacity,
            'monthly_contribution' => $contribution,
            'loan_amount'          => $capacity * $contribution,
        ]);
    }
}
