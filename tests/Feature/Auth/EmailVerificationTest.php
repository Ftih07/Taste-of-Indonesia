<?php

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    private function unverifiedCustomer(): User
    {
        $user = User::factory()->unverified()->create();
        $user->addRole('customer');

        return $user;
    }

    public function test_checkout_and_listing_a_business_need_a_confirmed_email(): void
    {
        $user = $this->unverifiedCustomer();
        $business = Business::factory()->create();

        $this->actingAs($user)->get(route('checkout.show', $business->id))->assertRedirect(route('verification.notice'));
        $this->get(route('business.register'))->assertRedirect(route('verification.notice'));
        $this->get(route('business.claim'))->assertRedirect(route('verification.notice'));

        // Browsing and the cart still work.
        $this->get(route('cart.get'))->assertOk();
        $this->get(route('verification.notice'))->assertOk()->assertSee($user->email);
    }

    public function test_the_link_confirms_the_address_and_returns_to_checkout(): void
    {
        Notification::fake();
        $user = $this->unverifiedCustomer();
        $business = Business::factory()->create();

        $this->actingAs($user)->get(route('checkout.show', $business->id));
        $this->post(route('verification.send'))->assertSessionHas('success');

        $url = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$url) {
            $url = $notification->toMail($user)->actionUrl;

            return true;
        });

        // Signed relative to the path, so it still verifies when the scheme or host differ (HTTPS tunnel/proxy).
        $path = parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY);
        $this->get('http://tunnel.example'.$path)->assertRedirectContains('/checkout/'.$business->id);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_tampered_link_is_rejected(): void
    {
        $user = $this->unverifiedCustomer();

        $this->actingAs($user)->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
