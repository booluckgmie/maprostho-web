<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_register_as_pending_with_recorded_consent_and_are_not_logged_in()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'a-long-test-password',
            'password_confirmation' => 'a-long-test-password',
            'consent' => '1',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login', absolute: false));

        $user = \App\Models\User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('pending', $user->status);
        $this->assertDatabaseHas('consents', ['user_id' => $user->id, 'purpose' => 'membership']);
    }

    public function test_registration_without_consent_is_rejected()
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'a-long-test-password',
            'password_confirmation' => 'a-long-test-password',
        ])->assertSessionHasErrors('consent');

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_pending_must_reset_and_locked_accounts_cannot_log_in()
    {
        $pending = \App\Models\User::factory()->pending()->create();
        $this->post('/login', ['email' => $pending->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $legacy = \App\Models\User::factory()->create(['must_reset_password' => true]);
        $this->post('/login', ['email' => $legacy->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $active = \App\Models\User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $active->email, 'password' => 'wrong']);
        }
        $this->assertTrue($active->fresh()->isLocked());
        $this->post('/login', ['email' => $active->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
