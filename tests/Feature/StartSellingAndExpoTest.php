<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessClaim;
use App\Models\Notification;
use App\Models\ParticipantRegisterProsperityExpo;
use App\Models\Type;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StartSellingAndExpoTest extends TestCase
{
    public function test_a_customer_can_register_one_business_and_then_sees_its_status(): void
    {
        $customer = $this->customer();
        $type = Type::factory()->create(['title' => 'Restaurant']);

        $this->actingAs($customer)->get(route('business.register'))->assertOk()->assertSee('Tell us about your business');

        $this->post(route('business.register.store'), ['name' => 'Warung Sari', 'type_id' => $type->id, 'location' => 'https://maps.google.com/?q=1'])
            ->assertRedirect(route('business.register'));

        $business = Business::sole();
        $this->assertFalse((bool) $business->is_verified);
        $this->assertSame($customer->id, $business->user_id);
        $this->assertStringEndsWith('/register-business', Notification::sole()->url);

        // Each real request loads a fresh user; drop the relations cached by the first request.
        $this->actingAs($customer->refresh());
        $this->get(route('business.register'))->assertSee("We're reviewing your request", false)->assertSee('Warung Sari')->assertDontSee('Submit for review');
        $this->get(route('business.claim'))->assertSee("We're reviewing your request", false);

        $this->post(route('business.register.store'), ['name' => 'Second', 'type_id' => $type->id])->assertSessionHas('error');
        $this->assertSame(1, Business::count());
    }

    public function test_verified_owners_are_sent_to_their_dashboard(): void
    {
        [$seller] = $this->seller();

        $this->actingAs($seller)->get(route('business.register'))->assertRedirect(route('dashboard'));
        $this->get(route('business.claim'))->assertRedirect(route('dashboard'));
    }

    public function test_claim_lists_only_unowned_businesses_and_escapes_their_names(): void
    {
        $customer = $this->customer();
        Business::factory()->create(['name' => '<img src=x onerror=alert(1)>', 'user_id' => null]);
        [, $owned] = $this->seller();

        $this->actingAs($customer)->get(route('business.claim'))
            ->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee($owned->name);
    }

    public function test_claiming_again_after_a_rejection_goes_back_to_review(): void
    {
        $customer = $this->customer();
        $listing = Business::factory()->create(['user_id' => null]);
        BusinessClaim::create(['user_id' => $customer->id, 'business_id' => $listing->id, 'status' => 'rejected']);

        $this->actingAs($customer)->post(route('business.claim.store'), ['business_id' => $listing->id])
            ->assertRedirect(route('business.claim'));

        $this->assertSame('pending', BusinessClaim::sole()->status);
        $this->actingAs($customer->refresh())->get(route('business.claim'))->assertSee($listing->name)->assertSee("We're reviewing your request", false);
    }

    public function test_businesses_with_an_owner_cannot_be_claimed(): void
    {
        [, $owned] = $this->seller();

        $this->actingAs($this->customer())->post(route('business.claim.store'), ['business_id' => $owned->id])->assertSessionHas('error');
        $this->assertSame(0, BusinessClaim::count());
    }

    public function test_expo_registration_issues_a_ticket(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->get(route('prosperity-expo.create'))->assertOk()->assertSee('Prosperity Expo 2025')->assertSee('Exhibitor');

        $response = $this->post(route('prosperity-expo.store'), [
            'name' => 'Sari Dewi', 'email' => 'sari@example.com', 'company_name' => 'Kopi Nusantara', 'position' => 'Founder',
            'contact' => '+62 812 0000 0000', 'participant_type' => 'Visitor : Free', 'company_type' => 'Food & beverage',
            'product_description' => 'Single-origin Indonesian coffee.',
        ]);

        $participant = ParticipantRegisterProsperityExpo::sole();
        $response->assertRedirect(route('prosperity-expo.thankyou', $participant->qr_code));
        Storage::disk('local')->assertExists("pdfs/registration-{$participant->id}.pdf");

        $this->get(route('prosperity-expo.thankyou', $participant->qr_code))
            ->assertOk()
            ->assertSee('Sari Dewi')
            ->assertSee('Visitor')
            ->assertSee('data:image/png;base64,', false);
    }

    public function test_expo_rejects_unknown_participation_types_and_keeps_the_input(): void
    {
        $this->from(route('prosperity-expo.create'))->post(route('prosperity-expo.store'), [
            'name' => 'Sari', 'email' => 'sari@example.com', 'participant_type' => 'VIP : Rp. 0',
        ])->assertSessionHasErrors('participant_type')->assertSessionHasInput('name', 'Sari');

        $this->assertSame(0, ParticipantRegisterProsperityExpo::count());
    }
}
