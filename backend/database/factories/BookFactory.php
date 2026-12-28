<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'isbn' => (string) fake()->unique()->numerify('978##########'),
            'publisher_id' => Publisher::factory(),
            'publication_year' => fake()->numberBetween(1950, (int) date('Y')),
            'edition' => fake()->numberBetween(1, 5).'th',
            'language' => 'en',
            'pages' => fake()->numberBetween(80, 900),
            'description' => fake()->paragraph(),
        ];
    }
}
