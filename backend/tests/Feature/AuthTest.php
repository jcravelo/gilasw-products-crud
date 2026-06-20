<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_valid_credentials_returns_a_token(): void
    {
        User::factory()->create(['email' => 'demo@email.com', 'password' => 'demo']);

        $res = $this->postJson('/api/v1/login', [
            'email' => 'demo@email.com',
            'password' => 'demo',
        ]);

        $res->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']])
            ->assertJsonMissingPath('user.password');
    }

    public function test_login_with_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'demo@email.com', 'password' => 'demo']);

        $this->postJson('/api/v1/login', ['email' => 'demo@email.com', 'password' => 'nope'])
            ->assertStatus(422);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_logout_responds_no_content(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/logout')->assertNoContent();
    }
}
