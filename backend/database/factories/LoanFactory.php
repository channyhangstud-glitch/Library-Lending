<?php

namespace Database\Factories;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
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
            'member_id' => Member::factory(),
            'book_copy_id' => BookCopy::factory(),
            'borrowed_at' => now()->subDays(3),
            'due_at' => now()->addDays(11),
            'returned_at' => null,
            'renewed_count' => 0,
            'notes' => null,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'returned_at' => now()->subDay(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'borrowed_at' => now()->subDays(30),
            'due_at' => now()->subDays(16),
        ]);
    }
}
