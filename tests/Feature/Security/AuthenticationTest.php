<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    private function customerWith(string $email, string $name = 'Budi'): User
    {
        $user = User::factory()->create(['email' => $email, 'name' => $name, 'password' => 'secret123', 'remember_token' => null]);
        $user->addRole('customer');

        return $user;
    }

    public function test_registration_requires_a_real_email_and_a_strong_password(): void
    {
        $this->post('/register', [
            'username' => 'not-an-email',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])->assertSessionHasErrors(['username', 'password']);

        Notification::fake();

        $this->post('/register', [
            'username' => 'siti@example.com',
            'password' => 'nasigoreng1',
            'password_confirmation' => 'nasigoreng1',
        ])->assertRedirect(route('home'));

        // Signed in straight away, with a link to confirm the address.
        $user = User::where('email', 'siti@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertSame('siti', $user->name);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_login_matches_email_only_not_display_name(): void
    {
        $this->customerWith('budi@example.com', 'Budi');

        $this->post('/login', ['username' => 'Budi', 'password' => 'secret123'])
            ->assertSessionHasErrors('error');
        $this->assertGuest();

        $this->post('/login', ['username' => 'budi@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_legacy_accounts_whose_email_column_holds_a_username_can_still_log_in(): void
    {
        $this->customerWith('naufal');

        $this->post('/login', ['username' => 'naufal', 'password' => 'secret123'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_session_is_regenerated_on_login(): void
    {
        $this->customerWith('budi@example.com');
        $this->startSession();
        $before = session()->getId();

        $this->post('/login', ['username' => 'budi@example.com', 'password' => 'secret123']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_remember_me_is_opt_in(): void
    {
        $user = $this->customerWith('budi@example.com');

        $this->post('/login', ['username' => 'budi@example.com', 'password' => 'secret123']);
        $this->assertNull($user->fresh()->remember_token);

        $this->post('/logout');
        $this->post('/login', ['username' => 'budi@example.com', 'password' => 'secret123', 'remember' => '1']);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_repeated_failures_are_rate_limited(): void
    {
        $this->customerWith('budi@example.com');

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['username' => 'budi@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['username' => 'budi@example.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('error');
        $this->assertGuest();
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('error'));
    }

    public function test_partner_portal_requires_the_partner_role(): void
    {
        $this->customerWith('budi@example.com');

        $this->post(route('partner.login.submit'), ['username' => 'budi@example.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('error');
        $this->assertGuest();

        $partner = User::factory()->create(['email' => 'kurir@example.com', 'password' => 'secret123']);
        $partner->addRole('partner');

        $this->post(route('partner.login.submit'), ['username' => 'kurir@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('partner.orders.index'));
    }

    public function test_old_testimonial_urls_redirect_to_the_new_ones(): void
    {
        $this->get('/testimonial/login')->assertRedirect('/login')->assertStatus(301);
        $this->get('/testimonial/register')->assertRedirect('/register')->assertStatus(301);
    }

    public function test_validation_errors_are_shown_next_to_the_field(): void
    {
        $this->from('/register')->followingRedirects()
            ->post('/register', ['username' => 'nope', 'password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="username-error"', false);
    }
}
