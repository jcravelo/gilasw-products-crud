<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_users_index_requires_authentication(): void
    {
        User::factory()->create();

        $this->getJson('/api/v1/users')->assertStatus(401);
    }

    public function test_authenticated_user_can_list_users(): void
    {
        $this->actingAsUser();
        User::factory()->count(2)->create();

        $res = $this->getJson('/api/v1/users');
        $res->assertOk();
        $this->assertSame(3, $res->json('meta.total')); // 2 + the acting user
    }

    public function test_create_user_hashes_password_and_hides_it(): void
    {
        $this->actingAsUser();

        $res = $this->postJson('/api/v1/users', [
            'name' => 'Alice',
            'email' => 'alice@email.com',
            'password' => 'secret123',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.email', 'alice@email.com')
            ->assertJsonMissingPath('data.password');

        $stored = User::where('email', 'alice@email.com')->first();
        $this->assertNotSame('secret123', $stored->password);
        $this->assertTrue(Hash::check('secret123', $stored->password));
    }

    public function test_create_validation_failures(): void
    {
        $this->actingAsUser();
        User::factory()->create(['email' => 'taken@email.com']);

        $this->postJson('/api/v1/users', ['email' => 'a@b.com', 'password' => 'secret123'])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->postJson('/api/v1/users', ['name' => 'Dup', 'email' => 'taken@email.com', 'password' => 'secret123'])
            ->assertStatus(422)->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/users', ['name' => 'Shorty', 'email' => 'c@d.com', 'password' => 'no'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_update_allows_keeping_own_email_and_changing_password(): void
    {
        $this->actingAsUser();
        $u = User::factory()->create(['email' => 'keep@email.com']);

        $this->patchJson("/api/v1/users/{$u->id}", ['email' => 'keep@email.com', 'password' => 'newsecret'])
            ->assertOk();

        $this->assertTrue(Hash::check('newsecret', $u->fresh()->password));
    }

    public function test_destroy_deletes_user(): void
    {
        $this->actingAsUser();
        $u = User::factory()->create();

        $this->deleteJson("/api/v1/users/{$u->id}")->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $u->id]);
    }
}
