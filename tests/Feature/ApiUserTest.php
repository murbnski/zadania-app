<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiUserTest extends TestCase
{
    public function test_guest_cannot_access_the_user_endpoint(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_guest_gets_json_error_without_accept_header(): void
    {
        $this->get('/api/user')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_authenticated_user_can_access_the_user_endpoint(): void
    {
        $user = User::factory()->make();

        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', $user->email)
            ->assertJsonMissingPath('password');
    }

    public function test_inactive_user_gets_403(): void
    {
        Sanctum::actingAs(User::factory()->inactive()->make());

        $this->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'Twoje konto jest nieaktywne. Skontaktuj się z administratorem.')
            ->assertJsonMissingPath('email');
    }

    public function test_requests_over_the_limit_get_429(): void
    {
        $this->freezeTime();
        Sanctum::actingAs(User::factory()->make());

        foreach (range(1, 60) as $request) {
            $this->getJson('/api/user')->assertOk();
        }

        $this->getJson('/api/user')->assertTooManyRequests();

        $this->travel(61)->seconds();
        $this->getJson('/api/user')->assertOk();
    }
}
