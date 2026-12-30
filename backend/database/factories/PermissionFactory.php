<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $resource = fake()->unique()->word();

        return [
            'permission_key' => Str::slug($resource).'.'.fake()->randomElement(['view', 'manage']),
            'description' => fake()->sentence(),
        ];
    }
}
