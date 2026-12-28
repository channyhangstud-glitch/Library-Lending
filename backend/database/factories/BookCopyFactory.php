<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'barcode' => 'BC-'.fake()->unique()->numerify('########'),
            'status' => BookCopy::STATUS_AVAILABLE,
            'location' => fake()->randomElement(['A1', 'B2', 'C3', 'D4']),
            'acquired_at' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BookCopy::STATUS_BORROWED,
        ]);
    }
}
