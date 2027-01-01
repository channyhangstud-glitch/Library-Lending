<?php

namespace Database\Factories;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'copy_id' => BookCopy::factory(),
            'member_id' => Member::factory(),
            'processed_by_user_id' => User::factory(),
            'issue_date' => today()->subDays(3),
            'due_date' => today()->addDays(11),
            'return_date' => null,
            'loan_status' => Loan::STATUS_BORROWED,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'return_date' => today()->subDay(),
            'loan_status' => Loan::STATUS_RETURNED,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'issue_date' => today()->subDays(30),
            'due_date' => today()->subDays(16),
        ]);
    }
}
