<?php

namespace App\Http\Middleware;

use App\Models\TrafficLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Records page views for the admin traffic widgets.
 *
 * Only successful GET page loads by people are counted: admin panel,
 * Livewire/AJAX calls, webhooks, health checks, assets and bots are
 * skipped. The row is written after the response has been sent.
 */
class TrackTraffic
{
    private const IGNORED_PATHS = ['admin', 'admin/*', 'livewire/*', 'filament/*', 'stripe/*', 'up', 'storage/*', 'api/*', 'sitemap.xml', 'robots.txt'];

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|monitor|curl|wget|python-requests|headless/i';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $this->shouldRecord($request, $response)) {
            return;
        }

        try {
            TrafficLog::create([
                'ip_address' => $request->ip(),
                'url' => Str::limit($request->fullUrl(), 2000, ''),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            ]);
        } catch (Throwable $e) {
            // Analytics must never break a page view.
            report($e);
        }
    }

    public function shouldRecord(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && ! $request->ajax()
            && ! $request->expectsJson()
            && $response->isSuccessful()
            && ! $request->is(...self::IGNORED_PATHS)
            && ! preg_match(self::BOT_PATTERN, (string) $request->userAgent());
    }
}
