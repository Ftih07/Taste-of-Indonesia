<?php

namespace App\Services;

use App\Models\ReviewScrapper;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Reads public business details from a Google Maps place page with a
 * headless browser (resources/scripts/google-maps-scraper.cjs).
 *
 * The URL is passed to Node as a process argument, never interpolated
 * into code, and must point at Google Maps.
 */
class GoogleMapsScraper
{
    private const ALLOWED_HOSTS = ['google.com', 'www.google.com', 'maps.google.com', 'maps.app.goo.gl', 'goo.gl'];

    public static function isGoogleMapsUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https') {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (! in_array($host, self::ALLOWED_HOSTS, true)) {
            return false;
        }

        // goo.gl links are only accepted as Maps short links.
        return match ($host) {
            'google.com', 'www.google.com' => str_starts_with($path, '/maps'),
            'goo.gl' => str_starts_with($path, '/maps'),
            default => true,
        };
    }

    public function scrapeFromUrl(string $mapsUrl): ?ReviewScrapper
    {
        if (! self::isGoogleMapsUrl($mapsUrl)) {
            Log::warning('Refusing to scrape a non Google Maps URL', ['url' => $mapsUrl]);

            return null;
        }

        try {
            $result = Process::timeout(120)->run([
                'node',
                resource_path('scripts/google-maps-scraper.cjs'),
                $mapsUrl,
            ]);
        } catch (Throwable $e) {
            // Shared hosting usually has no Node/Chromium or blocks proc_open.
            Log::error('Google Maps scraper could not start', ['error' => $e->getMessage()]);

            return null;
        }

        if ($result->failed()) {
            Log::error('Google Maps scraper failed', ['error' => $result->errorOutput()]);

            return null;
        }

        $data = json_decode(trim($result->output()), true);

        if (! is_array($data) || empty($data['name'])) {
            Log::error('Google Maps scraper returned no usable data', ['output' => $result->output()]);

            return null;
        }

        return ReviewScrapper::create([
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'website' => $data['website'] ?? null,
            'rating' => $data['rating'] ?? null,
            'reviews' => $data['reviews'] ?? null,
            'maps_url' => $mapsUrl,
            'additional_data' => $data['additionalData'] ?? [],
        ]);
    }
}
