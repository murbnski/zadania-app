<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_own_password_and_stays_logged_in(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/password')->assertOk();
        $this->put('/password', [
            'current_password' => 'password',
            'password' => 'NoweHaslo1',
            'password_confirmation' => 'NoweHaslo1',
        ])->assertRedirect('/password')->assertSessionHas('status');

        $this->assertTrue(Hash::check('NoweHaslo1', $user->refresh()->password));
        $this->get('/')->assertOk();
    }

    public function test_current_password_must_be_correct(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/password', [
            'current_password' => 'zle-haslo',
            'password' => 'NoweHaslo1',
            'password_confirmation' => 'NoweHaslo1',
        ])->assertSessionHasErrors(['current_password' => 'Podane hasło jest nieprawidłowe.']);

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_password_change_ends_other_sessions(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/')->assertOk();

        User::find($user->id)->update(['password' => 'NoweHaslo1']);
        $this->app['auth']->forgetGuards();

        $this->get('/')->assertRedirect('/login');
    }
}
