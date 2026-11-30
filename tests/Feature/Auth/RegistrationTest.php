<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class RegistrationTest extends TestCase
{
    /**
     * Public registration screen must not be accessible.
     */
    public function test_registration_screen_is_not_available(): void
    {
        $this->get('/register')
            ->assertNotFound();
    }

    /**
     * Public registration endpoint must not create accounts.
     */
    public function test_new_users_cannot_register_publicly(): void
    {
        $this->post('/register', [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'unauthorized@example.com',
        ]);
    }
}
