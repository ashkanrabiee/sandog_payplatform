<?php

use Illuminate\Http\JsonResponse;

it('returns 404 JSON for unknown API routes', function (): void {
    $response = $this->getJson('/api/v1/nonexistent-endpoint');

    $response->assertStatus(404)
        ->assertJsonStructure(['success', 'message', 'errors', 'code'])
        ->assertJson(['success' => false, 'code' => 'NOT_FOUND']);
});

it('returns 401 JSON for protected routes without token', function (): void {
    $response = $this->getJson('/api/v1/wallet/balance');

    $response->assertStatus(401)
        ->assertJsonStructure(['success', 'message', 'errors', 'code'])
        ->assertJson(['success' => false, 'code' => 'UNAUTHENTICATED']);
});
