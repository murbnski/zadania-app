<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\TestUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function formData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ewa',
            'last_name' => 'Zielińska',
            'email' => 'ewa@example.com',
            'password' => 'Haslo123',
            'password_confirmation' => 'Haslo123',
            'phone' => '+48 600 700 800',
            'position' => 'Księgowa',
            'role' => 'user',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_regular_user_cannot_manage_users(): void
    {
        $other = User::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/users')->assertForbidden()->assertSee('Brak dostępu');
        $this->get('/users/create')->assertForbidden();
        $this->post('/users', $this->formData())->assertForbidden();
        $this->get("/users/{$other->id}/edit")->assertForbidden();
        $this->put("/users/{$other->id}", $this->formData())->assertForbidden();
        $this->delete("/users/{$other->id}/activation")->assertForbidden();

        $this->get('/')->assertOk()->assertDontSee('Użytkownicy');
        $this->assertDatabaseCount('users', 2);
        $this->assertTrue($other->refresh()->is_active);
    }

    public function test_admin_can_search_and_filter_users(): void
    {
        $this->actingAs(User::factory()->admin()->create(['first_name' => 'Adam', 'last_name' => 'Admin', 'email' => 'admin@example.com']));
        User::factory()->create(['first_name' => 'Kinga', 'last_name' => 'Kowalska', 'email' => 'jan@example.com']);
        User::factory()->inactive()->create(['first_name' => 'Ola', 'last_name' => 'Wrona', 'email' => 'ola@example.com']);

        $this->get('/users')->assertSee('Kowalska')->assertSee('Wrona');
        $this->get('/users?search=kowal')->assertSee('Kowalska')->assertDontSee('Wrona');
        $this->get('/users?search=Kinga')->assertSee('Kowalska')->assertDontSee('Wrona');
        $this->get('/users?search=kinga+kowalska')->assertSee('Kowalska')->assertDontSee('Wrona');
        $this->get('/users?search=ola@')->assertSee('Wrona')->assertDontSee('Kowalska');
        $this->get('/users?status=active')->assertSee('Kowalska')->assertDontSee('Wrona');
        $this->get('/users?status=inactive')->assertSee('Wrona')->assertDontSee('Kowalska');
        $this->get('/users?status=inactive&search=jan@')->assertSee('Nie znaleziono użytkowników.');
    }

    public function test_user_list_shows_initials_and_status(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->inactive()->create(['first_name' => 'Łukasz', 'last_name' => 'Żak']);

        $this->get('/users')->assertSee('ŁŻ')->assertSee('Nieaktywny');
    }

    public function test_edit_form_returns_errors_as_json_for_the_modal(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();

        $this->putJson("/users/{$user->id}", $this->formData(['first_name' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name' => 'Pole imię jest wymagane.']);
    }

    public function test_user_list_is_paginated(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->count(20)->create();

        $this->get('/users')->assertSee('Strona 1 z 2')->assertSee('Następna');
    }

    public function test_sample_users_are_not_duplicated_when_seeded_again(): void
    {
        $this->seed(TestUsersSeeder::class);
        $this->seed(TestUsersSeeder::class);

        $this->assertDatabaseCount('users', 100);
    }

    public function test_admin_can_add_a_user_who_can_log_in(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/users/create')->assertOk();
        $this->post('/users', $this->formData(['email' => 'Ewa@Example.com']))->assertRedirect('/users');

        $this->assertDatabaseHas('users', ['email' => 'ewa@example.com', 'position' => 'Księgowa', 'role' => 'user']);

        $this->post('/logout');
        $this->post('/login', ['email' => 'ewa@example.com', 'password' => 'Haslo123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_user_data_is_validated(): void
    {
        $this->actingAs(User::factory()->admin()->create(['email' => 'zajety@example.com']));

        $this->post('/users', $this->formData([
            'first_name' => '',
            'email' => 'zajety@example.com',
            'password' => 'krotkie',
            'phone' => 'abc',
            'role' => 'szef',
        ]))->assertSessionHasErrors(['first_name', 'email', 'password', 'phone', 'role']);

        // Such an address could not log in, see LoginRequest.
        $this->post('/users', $this->formData(['email' => "e\u{FE0F}wa@example.com"]))->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_can_edit_a_user_without_changing_the_password(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $user = User::factory()->create(['email' => 'ewa@example.com']);
        $password = $user->password;

        $this->get("/users/{$user->id}/edit")->assertOk()->assertSee('ewa@example.com');
        $this->put("/users/{$user->id}", $this->formData([
            'password' => '',
            'password_confirmation' => '',
            'role' => 'admin',
        ]))->assertRedirect('/users');

        $user->refresh();
        $this->assertSame('Ewa Zielińska', $user->full_name);
        $this->assertSame(Role::Admin, $user->role);
        $this->assertSame($password, $user->password);
    }

    public function test_admin_can_deactivate_and_activate_a_user(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();

        $this->delete("/users/{$user->id}/activation")->assertRedirect();
        $this->assertFalse($user->refresh()->is_active);

        $this->post("/users/{$user->id}/activation")->assertRedirect();
        $this->assertTrue($user->refresh()->is_active);
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->delete("/users/{$admin->id}/activation")->assertForbidden();
        $this->put("/users/{$admin->id}", $this->formData(['role' => 'user', 'is_active' => '0']))
            ->assertRedirect('/users');

        $admin->refresh();
        $this->assertSame('Ewa', $admin->first_name);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);
    }

    public function test_user_content_is_escaped(): void
    {
        User::factory()->create([
            'first_name' => '<script>alert("imię")</script>',
            'position' => '<script>alert("stanowisko")</script>',
        ]);
        $this->actingAs(User::factory()->admin()->create(['last_name' => '<script>alert("nazwisko")</script>']));

        foreach (['/users', '/permissions'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('<script>alert("imię")</script>')
                ->assertSee('<script>alert("nazwisko")</script>')
                ->assertDontSee('<script>alert(', false);
        }
    }
}
