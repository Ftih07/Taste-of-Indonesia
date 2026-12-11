<?php

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\Cart;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Testimonial;
use App\Models\User;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    public function test_an_account_without_records_is_deleted(): void
    {
        $user = $this->customer();
        Cart::create(['user_id' => $user->id, 'business_id' => Business::factory()->create()->id]);

        $this->actingAs($user)->get(route('account.delete'))->assertOk()->assertSee('Delete my account');
        $this->delete(route('account.destroy'), ['email' => strtoupper($user->email)])->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull(User::find($user->id));
        $this->assertSame(0, Cart::where('user_id', $user->id)->count());
    }

    public function test_an_account_with_orders_is_anonymised_and_can_not_sign_in(): void
    {
        $user = $this->customer();
        $user->forceFill(['contact' => '0400 000 000', 'address' => '1 Test St'])->save();
        $order = Order::factory()->for($user)->for(Payment::factory()->status('paid'))->create(['delivery_status' => 'delivered']);
        Notification::create(['user_id' => $user->id, 'title' => 'Hi', 'message' => 'Hello']);
        $email = $user->email;

        $this->actingAs($user)->delete(route('account.destroy'), ['email' => $email])->assertRedirect(route('home'));

        $user->refresh();
        $this->assertSame('Deleted user', $user->name);
        $this->assertNotSame($email, $user->email);
        $this->assertNull($user->contact);
        $this->assertNull($user->address);
        $this->assertFalse($user->hasRole('customer'));
        $this->assertSame(0, Notification::where('user_id', $user->id)->count());
        $this->assertTrue($order->fresh()->user->is($user));

        $this->post(route('login'), ['username' => $email, 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_reviews_stay_as_deleted_user(): void
    {
        $user = $this->customer();
        $review = Testimonial::factory()->create(['user_id' => $user->id, 'business_id' => Business::factory()->create()->id]);

        $this->actingAs($user)->delete(route('account.destroy'), ['email' => $user->email]);

        $this->assertSame('Deleted user', $review->fresh()->user->name);
    }

    public function test_it_must_be_confirmed_with_the_accounts_email(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->delete(route('account.destroy'), ['email' => 'someone@else.test'])->assertSessionHasErrors('email');

        $this->assertNotNull(User::find($user->id));
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_order_in_progress_blocks_it(): void
    {
        $user = $this->customer();
        Order::factory()->for($user)->create(); // waiting, payment pending

        $this->actingAs($user)->get(route('account.delete'))->assertSee('You have an order in progress')->assertDontSee('Delete my account');
        $this->delete(route('account.destroy'), ['email' => $user->email])->assertSessionHasErrors('email');
        $this->assertNotNull(User::find($user->id));
    }

    public function test_admins_and_partners_can_not_delete_themselves(): void
    {
        foreach ([$this->admin(), $this->userWithRole('partner')] as $user) {
            $this->actingAs($user)->delete(route('account.destroy'), ['email' => $user->email])->assertSessionHasErrors('email');
            $this->assertNotNull(User::find($user->id));
        }
    }

    public function test_a_sellers_store_is_released_hidden_and_the_admins_told(): void
    {
        $admin = $this->admin();
        [$seller, $business] = $this->seller();

        $this->actingAs($seller)->get(route('account.delete'))->assertSee($business->name.'</strong> is released', false);
        $this->delete(route('account.destroy'), ['email' => $seller->email]);

        $business->refresh();
        $this->assertNull($business->user_id);
        $this->assertFalse($business->is_published);
        $this->assertSame(1, Notification::where('user_id', $admin->id)->where('title', 'Store without an owner')->count());
    }

    public function test_a_store_with_orders_in_progress_blocks_its_seller(): void
    {
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($business)->create();
        OrderItem::factory()->for($order)->create();

        $this->actingAs($seller)->delete(route('account.destroy'), ['email' => $seller->email])->assertSessionHasErrors('email');
        $this->assertSame($seller->id, $business->fresh()->user_id);
    }
}
