<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\News;
use App\Models\TrafficLog;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    public function test_sitemap_lists_public_pages_only(): void
    {
        $store = Business::factory()->create(['name' => 'Warung Sitemap']);
        $closed = Business::factory()->create(['name' => 'Closed Down']);
        $closed->delete();
        $published = News::create(['title' => 'Published story', 'writer' => 'A', 'desc' => 'x', 'status' => 'published', 'image_news' => 'n.png']);
        $draft = News::create(['title' => 'Draft story', 'writer' => 'A', 'desc' => 'x', 'status' => 'draft', 'image_news' => 'n.png']);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $urls = [];
        foreach ($xml->url as $url) {
            $urls[] = (string) $url->loc;
        }

        $this->assertContains(route('home'), $urls);
        $this->assertContains(route('business.show', $store->slug), $urls);
        $this->assertContains(route('news.show', $published->slug), $urls);
        $this->assertNotContains(route('business.show', $closed->slug), $urls);
        $this->assertNotContains(route('news.show', $draft->slug), $urls);
    }

    public function test_robots_points_to_the_sitemap_and_keeps_private_areas_out(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: '.route('sitemap'))
            ->assertSee('Disallow: /dashboard')
            ->assertSee('Disallow: /admin');

        $this->assertSame(0, TrafficLog::count());
    }
}
