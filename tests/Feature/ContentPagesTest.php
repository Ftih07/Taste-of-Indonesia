<?php

namespace Tests\Feature;

use App\Models\Events;
use App\Models\News;
use Tests\TestCase;

class ContentPagesTest extends TestCase
{
    private function news(string $title, string $status = 'published'): News
    {
        return News::create(['title' => $title, 'writer' => 'Ayu', 'desc' => '<p>Body of '.$title.'</p><script>alert(1)</script>', 'status' => $status, 'image_news' => 'n.png']);
    }

    private function event(array $attributes = []): Events
    {
        return Events::create($attributes + [
            'title' => 'Satay Night', 'place_name' => 'Hall', 'street_name' => '1 Main St', 'type_events' => 'Food festival',
            'image_events' => 'e.png', 'desc' => '<p>Come hungry</p>', 'iframe' => 'https://www.google.com/maps/embed?pb=1',
            'contact_organizer' => [['type' => 'website', 'value' => 'https://example.com'], ['type' => 'website', 'value' => 'javascript:alert(1)']],
            'start_time' => now()->addDays(3), 'end_time' => now()->addDays(3)->addHours(4),
        ]);
    }

    public function test_news_index_lists_published_articles_with_pagination(): void
    {
        foreach (range(1, 10) as $i) {
            $this->news("Story {$i}");
        }
        $this->news('Secret draft', 'draft');

        $response = $this->get(route('news.index'))->assertOk()->assertDontSee('Secret draft');
        $this->assertSame(9, $response->viewData('articles')->count());
        $this->assertSame(10, $response->viewData('articles')->total());
    }

    public function test_article_page_sanitises_the_body_and_hides_drafts(): void
    {
        $article = $this->news('Kopi Culture');
        $draft = $this->news('Unfinished', 'draft');

        $this->get(route('news.show', $article->slug))
            ->assertOk()
            ->assertSee('<p>Body of Kopi Culture</p>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('"@type":"NewsArticle"', false);

        $this->get(route('news.show', $draft->slug))->assertNotFound();
    }

    public function test_event_page_shows_details_and_only_links_safe_contacts(): void
    {
        $event = $this->event();

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Satay Night')
            ->assertSee('"@type":"Event"', false)
            ->assertSee('href="https://example.com"', false)
            ->assertDontSee('href="javascript:alert(1)"', false)
            ->assertDontSee('This event has ended');
    }

    public function test_past_events_say_so(): void
    {
        $event = $this->event(['start_time' => now()->subDays(3), 'end_time' => now()->subDays(3)->addHour()]);

        $this->get(route('events.show', $event->slug))->assertSee('This event has ended');
    }
}
