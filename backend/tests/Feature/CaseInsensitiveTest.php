<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseInsensitiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_sign_in_ignores_the_case_of_the_email(): void
    {
        $this->postJson('/api/v1/login', ['email' => 'Admin@Example.com', 'password' => config('app.seed_password')])
            ->assertOk();
    }

    public function test_search_and_duplicate_checks_ignore_case(): void
    {
        Category::create(['category_name' => 'Mystery']);
        $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR));

        $this->getJson('/api/v1/categories?search=MYST')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/categories', ['category_name' => 'mystery'])->assertJsonValidationErrors('category_name');
    }
}
