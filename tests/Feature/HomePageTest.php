<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Events;
use App\Models\News;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_lists_featured_places_upcoming_events_and_published_news(): void
    {
        Business::factory()->count(8)->create();
        $event = ['place_name' => 'Hall', 'street_name' => 'St', 'type_events' => 'Expo', 'image_events' => 'e.png', 'desc' => 'x', 'contact_organizer' => [], 'iframe' => '-'];
        Events::create($event + ['title' => 'Future Fest', 'start_time' => now()->addWeek(), 'end_time' => now()->addWeek()->addHours(3)]);
        Events::create($event + ['title' => 'Past Fest', 'start_time' => now()->subWeek(), 'end_time' => now()->subWeek()->addHours(3)]);
        News::create(['title' => 'Published story', 'writer' => 'A', 'desc' => 'x', 'status' => 'published', 'image_news' => 'n.png']);
        News::create(['title' => 'Draft story', 'writer' => 'A', 'desc' => 'x', 'status' => 'draft', 'image_news' => 'n.png']);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('featured', fn ($featured) => $featured->count() === 6)
            ->assertSee('Future Fest')->assertDontSee('Past Fest')
            ->assertSee('Published story')->assertDontSee('Draft story')
            ->assertSee('"@type":"WebSite"', false);
    }

    public function test_nearby_returns_closest_first_within_the_radius(): void
    {
        Business::factory()->create(['name' => 'CBD', 'latitude' => -37.8136, 'longitude' => 144.9631]);
        Business::factory()->create(['name' => 'Richmond', 'latitude' => -37.8183, 'longitude' => 145.0018]);
        Business::factory()->create(['name' => 'Sydney', 'latitude' => -33.8688, 'longitude' => 151.2093]);
        Business::factory()->create(['name' => 'No location', 'latitude' => null, 'longitude' => null]);

        $this->getJson('/api/nearby-businesses?lat=-37.8136&lng=144.9631&radius=10')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'CBD')
            ->assertJsonPath('0.distance_km', 0)
            ->assertJsonPath('1.name', 'Richmond');
    }

    public function test_nearby_validates_its_input(): void
    {
        $this->getJson('/api/nearby-businesses')->assertUnprocessable();
        $this->getJson('/api/nearby-businesses?lat=200&lng=1')->assertUnprocessable();
        $this->getJson('/api/nearby-businesses?lat=1&lng=1&radius=5000')->assertUnprocessable();
    }
}
