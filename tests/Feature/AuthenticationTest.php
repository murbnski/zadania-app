<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        return [
            'start' => ['/', 'Start'],
            'poradnik' => ['/cmp-guide', 'Poradnik CMP'],
            'użytkownicy' => ['/users', 'Użytkownicy'],
            'uprawnienia' => ['/permissions', 'Uprawnienia'],
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (self::pages() as [$url]) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    #[DataProvider('pages')]
    public function test_logged_in_user_sees_page_and_own_name(string $url, string $heading): void
    {
        $user = User::factory()->admin()->create(['first_name' => 'Anna']);

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee($heading)
            ->assertSee('Anna')
            ->assertSee('Wyloguj');
    }

    public function test_login_form_is_visible_only_to_guests(): void
    {
        $this->get('/login')->assertOk()->assertSee('Zaloguj się');

        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/');
    }

    public function test_login_redirects_to_the_requested_page(): void
    {
        $user = User::factory()->create();

        $this->get('/users');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/users');

        $this->assertAuthenticatedAs($user);
    }

    public function test_session_id_changes_after_login(): void
    {
        $user = User::factory()->create();
        $this->get('/login');
        $id = session()->getId();

        // Without the cookie every request would get a new ID, so the test would always pass.
        $this->withCookie(config('session.cookie'), $id);
        $this->get('/login');
        $this->assertSame($id, session()->getId());

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertNotSame($id, session()->getId());
    }

    public function test_wrong_password_shows_polish_error(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'zle-haslo'])
            ->assertSessionHasErrors(['email' => 'Nieprawidłowy adres e-mail lub hasło.']);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Twoje konto jest nieaktywne. Skontaktuj się z administratorem.']);
        $this->assertGuest();

        // Without the right password the account's status is not revealed.
        $this->post('/login', ['email' => $user->email, 'password' => 'zle-haslo'])
            ->assertSessionHasErrors(['email' => 'Nieprawidłowy adres e-mail lub hasło.']);
    }

    public function test_user_deactivated_while_logged_in_loses_access(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_fields_are_validated(): void
    {
        $this->post('/login', ['email' => 'niepoprawny'])->assertSessionHasErrors([
            'email' => 'Pole adres e-mail musi być poprawnym adresem e-mail.',
            'password' => 'Pole hasło jest wymagane.',
        ]);
    }

    public function test_login_is_blocked_after_too_many_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'zle-haslo']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_invisible_characters_do_not_bypass_the_login_limit(): void
    {
        User::factory()->create(['email' => 'ewa@example.com']);

        // The database finds the same account for each of these addresses.
        foreach (["\u{FE0F}", "\u{034F}", "\u{0951}"] as $character) {
            $this->post('/login', ['email' => "e{$character}wa@example.com", 'password' => 'password'])
                ->assertSessionHasErrors(['email' => 'Pole adres e-mail musi być poprawnym adresem e-mail.']);
            $this->assertGuest();
        }
    }

    public function test_one_address_cannot_try_many_accounts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 30) as $number) {
            $this->post('/login', ['email' => "konto{$number}@example.com", 'password' => 'Wspolne123'])
                ->assertSessionHasErrors(['email' => 'Nieprawidłowy adres e-mail lub hasło.']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_logins_do_not_use_up_the_address_limit(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 31) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
            $this->post('/logout');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_unlocks_after_a_minute(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'zle-haslo']);
        }

        $this->travel(59)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Zbyt wiele prób logowania. Spróbuj ponownie za 1 s.']);
        $this->assertGuest();

        $this->travel(2)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_seeded_accounts_can_log_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin@intranet.local' => 'Admin123!', 'user@intranet.local' => 'User123!'] as $email => $password) {
            $this->post('/login', ['email' => $email, 'password' => $password])->assertRedirect('/');
            $this->post('/logout');
        }
    }

    public function test_test_accounts_are_not_seeded_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new DatabaseSeeder)->run();

        $this->assertDatabaseCount('users', 0);
    }
}
