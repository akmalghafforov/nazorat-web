<?php

namespace Tests\Feature;

use App\Enums\Role;

class AuthTest extends NazoratTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Назорат');
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = $this->userWithRole(Role::Inspector);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_in_tajik(): void
    {
        $user = $this->userWithRole(Role::Inspector);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Почта ё парол нодуруст аст.']);
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = $this->userWithRole(Role::Inspector, attrs: ['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->userWithRole(Role::Inspector);
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = $this->userWithRole(Role::Inspector);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_change_requires_strong_password(): void
    {
        $user = $this->userWithRole(Role::Inspector);

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password', 'password' => 'LongEnough12345', 'password_confirmation' => 'LongEnough12345',
        ])->assertSessionHasNoErrors();
    }

    public function test_locale_can_be_switched_to_russian(): void
    {
        $user = $this->userWithRole(Role::Inspector);

        $this->actingAs($user)->post('/locale/ru');
        $this->assertSame('ru', $user->fresh()->locale);
        $this->actingAs($user->fresh())->get('/')->assertSee('Обзор');
    }
}
