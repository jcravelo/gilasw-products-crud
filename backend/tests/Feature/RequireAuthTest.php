<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequireAuthTest extends TestCase
{
    use RefreshDatabase;

    public static function protectedEndpoints(): array
    {
        return [
            'products list' => ['get', '/api/v1/products'],
            'categories' => ['get', '/api/v1/categories'],
            'statuses' => ['get', '/api/v1/statuses'],
            'orders' => ['get', '/api/v1/orders'],
            'users' => ['get', '/api/v1/users'],
            'checkout' => ['post', '/api/v1/checkout'],
            'import' => ['post', '/api/v1/import'],
            'me' => ['get', '/api/v1/me'],
        ];
    }

    /**
     * @dataProvider protectedEndpoints
     */
    public function test_protected_endpoint_returns_401_without_a_token(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertStatus(401);
    }

    public function test_public_endpoints_are_reachable_without_a_token(): void
    {
        $this->getJson('/api/v1/health')->assertOk();
        // Login is public (422 for empty body, not 401).
        $this->postJson('/api/v1/login', [])->assertStatus(422);
    }
}
