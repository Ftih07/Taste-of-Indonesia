<?php

namespace Tests\Feature\Flows;

use App\Models\Business;
use App\Models\Order;
use App\Models\Testimonial;
use Tests\TestCase;

class ReviewsAndSessionTest extends TestCase
{
    public function test_free_testimonials_can_no_longer_be_posted(): void
    {
        $business = Business::factory()->create();

        $this->actingAs($this->customer())
            ->post("/business/{$business->slug}/testimonials", ['description' => 'Fake', 'rating' => 5])
            ->assertNotFound();

        $this->assertSame(0, Testimonial::count());
    }

    public function test_reviews_are_labelled_by_where_they_came_from(): void
    {
        $verified = Testimonial::factory()->create(['order_id' => Order::factory()]);
        $google = Testimonial::factory()->create(['user_id' => null, 'publishedAtDate' => '2024-05-01T10:00:00Z']);
        $community = Testimonial::factory()->create(['publishedAtDate' => now()]);

        $this->assertSame('verified', $verified->source);
        $this->assertSame('google', $google->source);
        $this->assertSame('community', $community->source);
    }

    public function test_sellers_stay_signed_in_while_active_and_are_signed_out_after_two_idle_hours(): void
    {
        [$seller] = $this->seller();
        $this->actingAs($seller)->get(route('dashboard'))->assertOk();

        $this->travel(90)->minutes();
        $this->get(route('dashboard'))->assertOk();

        $this->travel(90)->minutes(); // 90 minutes since the last request
        $this->get(route('dashboard'))->assertOk();

        $this->travel(121)->minutes();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
