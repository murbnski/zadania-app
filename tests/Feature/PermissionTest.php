<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>  $expected
     */
    private function assertPermissions(array $expected, User $user): void
    {
        $this->assertEqualsCanonicalizing($expected, $user->permissions()->get()->pluck('name')->all());
    }

    public function test_user_without_permissions_is_blocked_everywhere(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/cmp-guide', '/users', '/users/create', '/permissions'] as $url) {
            $this->get($url)->assertForbidden()->assertSee('Brak dostępu')->assertDontSee('unauthorized');
        }

        $this->get('/')->assertOk()
            ->assertSee('Nie masz jeszcze dostępu')
            ->assertDontSee('Poradnik CMP')
            ->assertDontSee('Użytkownicy')
            ->assertDontSee('Uprawnienia');
    }

    public function test_menu_shows_only_modules_with_view_permission(): void
    {
        $this->actingAs(User::factory()->withPermissions('guide:view')->create());

        $this->get('/')->assertSee('Poradnik CMP')->assertDontSee('Użytkownicy')->assertDontSee('Uprawnienia');
        $this->get('/cmp-guide')->assertOk();
    }

    public function test_view_permission_does_not_allow_changes(): void
    {
        $other = User::factory()->create(['email' => 'inny@example.com']);
        $this->actingAs(User::factory()->withPermissions('users:view')->create());

        $this->get('/users')->assertOk()
            ->assertSee('inny@example.com')
            ->assertDontSee('Dodaj użytkownika')
            ->assertDontSee('Edytuj')
            ->assertDontSee('Dezaktywuj');

        $this->post('/users', [])->assertForbidden();
        $this->get("/users/{$other->id}/edit")->assertForbidden();
        $this->put("/users/{$other->id}", [])->assertForbidden();
        $this->delete("/users/{$other->id}/activation")->assertForbidden();
        $this->assertTrue($other->refresh()->is_active);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $other = User::factory()->create();

        $this->actingAs(User::factory()->withPermissions('users:view', 'users:add')->create());
        $this->get('/users/create')->assertOk();
        $this->get("/users/{$other->id}/edit")->assertForbidden();

        $this->actingAs(User::factory()->withPermissions('users:view', 'users:edit')->create());
        $this->get("/users/{$other->id}/edit")->assertOk();
        $this->get('/users/create')->assertForbidden();
        $this->delete("/users/{$other->id}/activation")->assertForbidden();

        $this->actingAs(User::factory()->withPermissions('users:view', 'users:delete')->create());
        $this->delete("/users/{$other->id}/activation")->assertRedirect();
        $this->assertFalse($other->refresh()->is_active);
    }

    public function test_editor_cannot_take_over_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();
        $password = $other->password;
        $this->actingAs(User::factory()->withPermissions('users:view', 'users:edit', 'users:delete')->create());

        $this->get("/users/{$admin->id}/edit")->assertForbidden();
        $this->put("/users/{$admin->id}", [])->assertForbidden();
        $this->delete("/users/{$admin->id}/activation")->assertForbidden();

        $this->put("/users/{$other->id}", [
            'first_name' => 'Ewa',
            'last_name' => 'Lis',
            'email' => 'ewa@example.com',
            'role' => 'admin',
            'is_active' => '1',
            'password' => 'Przejete1',
            'password_confirmation' => 'Przejete1',
        ])->assertRedirect('/users');

        $other->refresh();
        $this->assertSame('Ewa Lis', $other->full_name);
        $this->assertFalse($other->isAdmin());
        $this->assertSame($password, $other->password);
    }

    public function test_view_permission_opens_permissions_screen_read_only(): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->withPermissions('permissions:view')->create());

        $this->get('/')->assertSee('Uprawnienia');
        $this->get('/permissions')->assertOk()
            ->assertSee($user->email)
            ->assertSee('Masz dostęp tylko do podglądu uprawnień.')
            ->assertDontSee('Zapisz');

        $this->put('/permissions/guide', ['users' => [$user->id], 'granted' => [$user->id => ['view']]])
            ->assertForbidden();
        $this->assertPermissions([], $user);
    }

    public function test_admin_can_change_a_module_for_many_users(): void
    {
        $first = User::factory()->withPermissions('guide:view', 'users:view')->create();
        $second = User::factory()->create();
        $notOnPage = User::factory()->withPermissions('guide:view')->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/permissions?module=guide')->assertOk()->assertSee($first->email)->assertSee('Zapisz');

        // Other modules stay unchanged.
        $this->put('/permissions/guide', [
            'users' => [$first->id, $second->id],
            'granted' => [$second->id => ['view', 'edit']],
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertPermissions(['users:view'], $first);
        $this->assertPermissions(['guide:view', 'guide:edit'], $second);
        $this->assertPermissions(['guide:view'], $notOnPage);
    }

    public function test_revoking_view_revokes_the_whole_module(): void
    {
        $user = User::factory()->withPermissions('users:view', 'users:add', 'users:edit')->create();

        // This editor cannot revoke "add", so it stays together with the view it needs.
        $this->actingAs(User::factory()->withPermissions('permissions:view', 'permissions:edit', 'users:view', 'users:edit')->create());
        $this->put('/permissions/users', ['users' => [$user->id], 'granted' => [$user->id => ['edit']]]);
        $this->assertPermissions(['users:view', 'users:add'], $user);

        $this->actingAs(User::factory()->admin()->create());
        $this->put('/permissions/users', ['users' => [$user->id], 'granted' => [$user->id => ['add', 'edit']]]);
        $this->assertPermissions([], $user);
    }

    public function test_permissions_screen_can_be_searched_and_rejects_unknown_modules(): void
    {
        User::factory()->create(['first_name' => 'Kinga', 'last_name' => 'Lis', 'email' => 'kinga@example.com']);
        User::factory()->create(['first_name' => 'Ola', 'last_name' => 'Wrona', 'email' => 'ola@example.com']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/permissions?module=users&search=kinga')
            ->assertSee('kinga@example.com')
            ->assertDontSee('ola@example.com');
        $this->put('/permissions/nieznany', ['users' => [1]])->assertNotFound();
    }

    public function test_non_admin_can_grant_only_permissions_they_have(): void
    {
        $user = User::factory()->withPermissions('users:view', 'users:add')->create();
        $editor = User::factory()->withPermissions('permissions:view', 'permissions:edit', 'users:view', 'users:edit')->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($editor);

        $this->put('/permissions/users', ['users' => [$user->id], 'granted' => [$user->id => ['view', 'edit', 'delete']]])
            ->assertRedirect();
        $this->assertPermissions(['users:view', 'users:add', 'users:edit'], $user);

        // One forbidden row rejects the whole form.
        foreach ([$editor, $admin] as $protected) {
            $this->put('/permissions/users', ['users' => [$user->id, $protected->id]])->assertForbidden();
        }
        $this->assertPermissions(['users:view', 'users:add', 'users:edit'], $user);
    }

    public function test_seeded_accounts_have_expected_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertCount(10, User::firstWhere('email', 'admin@intranet.local')->permissions);
        $this->assertPermissions(['guide:view'], User::firstWhere('email', 'user@intranet.local'));
        $this->assertPermissions(['guide:view'], User::firstWhere('email', 'test001@intranet.local'));
    }

    public function test_non_admin_cannot_add_an_admin_account(): void
    {
        $this->actingAs(User::factory()->withPermissions('users:view', 'users:add')->create());

        $this->post('/users', [
            'first_name' => 'Ewa',
            'last_name' => 'Lis',
            'email' => 'ewa@example.com',
            'password' => 'Haslo123',
            'password_confirmation' => 'Haslo123',
            'role' => 'admin',
            'is_active' => '0',
        ])->assertRedirect('/users')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'ewa@example.com', 'role' => 'user', 'is_active' => true]);
    }

    public function test_activation_needs_the_delete_permission(): void
    {
        $inactive = User::factory()->inactive()->create();
        $inactiveAdmin = User::factory()->admin()->inactive()->create();

        $this->actingAs(User::factory()->withPermissions('users:view', 'users:add', 'users:edit')->create());
        $this->post("/users/{$inactive->id}/activation")->assertForbidden();
        $this->assertFalse($inactive->refresh()->is_active);

        $this->actingAs(User::factory()->withPermissions('users:view', 'users:delete')->create());
        $this->post("/users/{$inactiveAdmin->id}/activation")->assertForbidden();
        $this->assertFalse($inactiveAdmin->refresh()->is_active);
        $this->post("/users/{$inactive->id}/activation")->assertRedirect();
        $this->assertTrue($inactive->refresh()->is_active);
    }

    public function test_invalid_permission_data_changes_nothing(): void
    {
        $user = User::factory()->withPermissions('guide:view')->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->put('/permissions/guide', ['users' => [$user->id], 'granted' => [$user->id => ['view', 'edit', 'szef']]])
            ->assertSessionHasErrors("granted.{$user->id}.2");
        $this->put('/permissions/guide', ['users' => range($user->id, $user->id + 100)])->assertSessionHasErrors('users');
        $this->put('/permissions/guide', [])->assertSessionHasErrors('users');

        $this->assertPermissions(['guide:view'], $user);
    }
}
