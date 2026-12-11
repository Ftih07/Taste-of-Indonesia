<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Events;
use App\Models\News;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use XMLWriter;

/**
 * sitemap.xml and robots.txt. Both are routes rather than files in public/
 * so the URLs follow APP_URL on every environment.
 */
class SitemapController extends Controller
{
    /** Areas that need an account; search engines have nothing to index there. */
    private const PRIVATE_PATHS = [
        '/admin', '/dashboard', '/partner', '/cart', '/checkout', '/order/', '/orders',
        '/chat', '/notifications', '/profile', '/prosperity-expo/', '/export', '/qr-download',
    ];

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), fn () => $this->build());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function build(): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $url = function (string $loc, ?CarbonInterface $lastmod = null) use ($xml) {
            $xml->startElement('url');
            $xml->writeElement('loc', $loc);
            if ($lastmod) {
                $xml->writeElement('lastmod', $lastmod->toAtomString());
            }
            $xml->endElement();
        };

        $url(route('home'));
        $url(route('tokorestoran'));
        $url(route('news.index'));
        $url(route('prosperity-expo.create'));
        $url(route('legal.terms'));
        $url(route('legal.privacy'));
        $url(route('legal.refunds'));

        Business::published()->select('slug', 'updated_at')->whereNotNull('slug')->orderBy('id')
            ->each(fn (Business $business) => $url(route('business.show', $business->slug), $business->updated_at));

        News::query()->select('slug', 'updated_at')->where('status', 'published')->whereNotNull('slug')->latest('date_published')
            ->each(fn (News $news) => $url(route('news.show', $news->slug), $news->updated_at));

        Events::query()->select('slug', 'updated_at')->whereNotNull('slug')->latest('start_time')
            ->each(fn (Events $event) => $url(route('events.show', $event->slug), $event->updated_at));

        $xml->endElement();

        return $xml->outputMemory();
    }
}
