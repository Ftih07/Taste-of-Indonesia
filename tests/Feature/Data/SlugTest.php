<?php

namespace Tests\Feature\Data;

use App\Models\Business;
use App\Models\Events;
use App\Models\News;
use Tests\TestCase;

class SlugTest extends TestCase
{
    public function test_business_slug_survives_a_rename(): void
    {
        $business = Business::factory()->create(['name' => 'Warung Bali']);
        $slug = $business->slug;

        $business->update(['name' => 'Warung Bali Melbourne']);

        $this->assertSame('warung-bali', $slug);
        $this->assertSame($slug, $business->fresh()->slug);
        $this->get(route('business.show', $slug))->assertOk();
    }

    public function test_duplicate_names_get_numbered_slugs(): void
    {
        $first = Business::factory()->create(['name' => 'Nasi Padang']);
        $first->delete(); // soft-deleted rows still hold their slug
        $second = Business::factory()->create(['name' => 'Nasi Padang']);

        $this->assertSame('nasi-padang', $first->slug);
        $this->assertSame('nasi-padang-2', $second->slug);
    }

    public function test_events_with_the_same_title_no_longer_collide(): void
    {
        $attributes = ['title' => 'Food Festival', 'place_name' => 'Hall', 'street_name' => 'St', 'type_events' => 'Expo',
            'image_events' => 'x.png', 'desc' => 'Fun', 'contact_organizer' => [], 'iframe' => '-',
            'start_time' => now(), 'end_time' => now()->addHour()];

        $a = Events::create($attributes);
        $b = Events::create($attributes);

        $this->assertSame('food-festival', $a->slug);
        $this->assertSame('food-festival-2', $b->slug);
    }

    public function test_editing_a_news_title_keeps_its_url_and_updates_reading_time(): void
    {
        News::create(['title' => 'Other story', 'writer' => 'A', 'desc' => 'x', 'status' => 'published', 'image_news' => 'a.png']);
        $news = News::create(['title' => 'Kopi Tubruk', 'writer' => 'A', 'desc' => 'short', 'status' => 'published', 'image_news' => 'a.png']);

        // Renaming to another article's title used to hit the unique index (500).
        $news->update(['title' => 'Other story', 'desc' => str_repeat('word ', 450)]);

        $this->assertSame('kopi-tubruk', $news->fresh()->slug);
        $this->assertSame(3, $news->fresh()->time_read);
    }
}
