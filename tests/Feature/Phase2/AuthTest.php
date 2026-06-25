<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('registers a new user with valid data', function (): void {
    $response = $this->postJson('/api/v1/auth/register', [
        'name'                  => 'علی رضایی',
        'national_id'           => '1234567890',
        'phone'                 => '09121234567',
        'email'                 => 'ali@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(201)
        ->assertJson(['success' => true])
        ->assertJsonPath('data.email', 'ali@example.com')
        ->assertJsonPath('data.role', 'member');

    $this->assertDatabaseHas('users', ['email' => 'ali@example.com']);
});

it('rejects registration with invalid national_id', function (): void {
    $response = $this->postJson('/api/v1/auth/register', [
        'name'                  => 'علی',
        'national_id'           => '123',
        'phone'                 => '09121234567',
        'email'                 => 'ali@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('national_id');
});

it('rejects registration with invalid Iranian phone', function (): void {
    $response = $this->postJson('/api/v1/auth/register', [
        'name'                  => 'علی',
        'national_id'           => '1234567890',
        'phone'                 => '12345',
        'email'                 => 'ali@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('phone');
});

it('logs in with valid credentials and returns a token', function (): void {
    $user = User::factory()->create(['email' => 'ali@example.com']);

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => 'ali@example.com',
        'password' => 'password',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['success', 'data' => ['user', 'token']]);
});

it('rejects login with wrong password', function (): void {
    User::factory()->create(['email' => 'ali@example.com']);

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => 'ali@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(401)->assertJson(['code' => 'INVALID_CREDENTIALS']);
});

it('rejects login for inactive account', function (): void {
    User::factory()->inactive()->create(['email' => 'inactive@example.com']);

    $response = $this->postJson('/api/v1/auth/login', [
        'email'    => 'inactive@example.com',
        'password' => 'password',
    ]);

    $response->assertStatus(403)->assertJson(['code' => 'ACCOUNT_INACTIVE']);
});

it('returns authenticated user via me endpoint', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/auth/me')
        ->assertStatus(200)
        ->assertJsonPath('data.id', $user->id);
});

it('blocks me endpoint without authentication', function (): void {
    $this->getJson('/api/v1/auth/me')->assertStatus(401);
});
