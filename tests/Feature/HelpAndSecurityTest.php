<?php

namespace Tests\Feature;

use App\Enums\Role;

class HelpAndSecurityTest extends NazoratTestCase
{
    public function test_help_page_shows_the_guide_in_the_users_language(): void
    {
        $user = $this->userWithRole(Role::Inspector);
        $this->actingAs($user)->get('/help')->assertOk()->assertSee('Дастури корбар');

        $user->update(['locale' => 'ru']);
        $this->actingAs($user->fresh())->get('/help')->assertOk()->assertSee('Руководство пользователя');
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
