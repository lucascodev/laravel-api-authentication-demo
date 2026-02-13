<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN_ROUTE = '/api/login';
    private const LOGOUT_ROUTE = '/api/logout';
    private const DEFAULT_PASSWORD = 'password123';

    private function createUser(string $password = self::DEFAULT_PASSWORD): User
    {
        return User::factory()->create([
            'password' => Hash::make($password),
        ]);
    }

    public function test_should_authenticate_with_valid_credentials(): void
    {
        $user = $this->createUser();

        $response = $this->postJson(self::LOGIN_ROUTE, [
            'email' => $user->email,
            'password' => self::DEFAULT_PASSWORD,
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email'],
            ])
            ->assertJsonFragment([
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ]);
    }

    public function test_should_fail_with_invalid_email(): void
    {
        $this->createUser();

        $response = $this->postJson(self::LOGIN_ROUTE, [
            'email' => 'nonexistent@example.com',
            'password' => self::DEFAULT_PASSWORD,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_should_fail_with_wrong_password(): void
    {
        $user = $this->createUser();

        $response = $this->postJson(self::LOGIN_ROUTE, [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_should_fail_without_email(): void
    {
        $response = $this->postJson(self::LOGIN_ROUTE, [
            'password' => self::DEFAULT_PASSWORD,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_should_fail_without_password(): void
    {
        $response = $this->postJson(self::LOGIN_ROUTE, [
            'email' => 'admin@example.com',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_should_fail_with_invalid_email_format(): void
    {
        $response = $this->postJson(self::LOGIN_ROUTE, [
            'email' => 'invalid-email',
            'password' => self::DEFAULT_PASSWORD,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_should_fail_with_short_password(): void
    {
        $response = $this->postJson(self::LOGIN_ROUTE, [
            'email' => 'admin@example.com',
            'password' => '123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_should_logout_with_valid_token(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('api-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson(self::LOGOUT_ROUTE);

        $response->assertOk()
            ->assertJsonFragment(['message' => 'Logout successful.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_should_fail_logout_without_authentication(): void
    {
        $response = $this->postJson(self::LOGOUT_ROUTE);

        $response->assertUnauthorized();
    }
}
