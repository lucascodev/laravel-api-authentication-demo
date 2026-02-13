<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private const USERS_ROUTE = '/api/users';
    private const USER_NAME = 'John Doe';
    private const USER_EMAIL = 'john@example.com';

    public function test_should_return_paginated_user_list(): void
    {
        User::factory()->count(3)->create();

        $response = $this->getJson(self::USERS_ROUTE);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'email', 'created_at'],
                ],
                'links',
                'meta',
            ])
            ->assertJsonCount(3, 'data');
    }

    public function test_should_return_empty_list_when_no_users(): void
    {
        $response = $this->getJson(self::USERS_ROUTE);

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_should_not_expose_password_in_listing(): void
    {
        User::factory()->create();

        $response = $this->getJson(self::USERS_ROUTE);

        $response->assertOk()
            ->assertJsonMissing(['password']);
    }

    public function test_should_return_correct_user_fields(): void
    {
        $user = User::factory()->create([
            'name' => self::USER_NAME,
            'email' => self::USER_EMAIL,
        ]);

        $response = $this->getJson(self::USERS_ROUTE);

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $user->id,
                'name' => self::USER_NAME,
                'email' => self::USER_EMAIL,
            ]);
    }

    public function test_should_filter_by_name(): void
    {
        User::factory()->create(['name' => self::USER_NAME]);
        User::factory()->create(['name' => 'Jane Smith']);

        $response = $this->getJson(self::USERS_ROUTE . '?name=John');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => self::USER_NAME]);
    }

    public function test_should_filter_by_email(): void
    {
        User::factory()->create(['email' => self::USER_EMAIL]);
        User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->getJson(self::USERS_ROUTE . '?email=john');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['email' => self::USER_EMAIL]);
    }

    public function test_should_respect_per_page(): void
    {
        User::factory()->count(5)->create();

        $response = $this->getJson(self::USERS_ROUTE . '?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5);
    }

    public function test_should_limit_per_page_to_100(): void
    {
        User::factory()->count(3)->create();

        $response = $this->getJson(self::USERS_ROUTE . '?per_page=500');

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_should_navigate_between_pages(): void
    {
        User::factory()->count(5)->create();

        $response = $this->getJson(self::USERS_ROUTE . '?per_page=2&page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }
}
