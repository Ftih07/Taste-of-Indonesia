<?php

namespace App\Services\Checkout;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Driving distance between two points (Google Distance Matrix API).
 */
class DistanceMatrix
{
    private const ENDPOINT = 'https://maps.googleapis.com/maps/api/distancematrix/json';

    /**
     * @throws DistanceUnavailable
     */
    public function kilometres(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $origin = round($fromLat, 5).','.round($fromLng, 5);
        $destination = round($toLat, 5).','.round($toLng, 5);

        return Cache::remember(
            "distance:{$origin}:{$destination}",
            now()->addMinutes((int) config('marketplace.distance_cache_minutes')),
            fn () => $this->fetch($origin, $destination),
        );
    }

    private function fetch(string $origin, string $destination): float
    {
        try {
            $metres = Http::timeout(10)
                ->retry(2, 200, throw: false)
                ->get(self::ENDPOINT, [
                    'origins' => $origin,
                    'destinations' => $destination,
                    'units' => 'metric',
                    'key' => config('services.google_maps.key'),
                ])
                ->json('rows.0.elements.0.distance.value');
        } catch (Throwable $e) {
            throw new DistanceUnavailable('Unable to calculate distance', previous: $e);
        }

        if (! is_numeric($metres)) {
            throw new DistanceUnavailable('Unable to calculate distance');
        }

        return $metres / 1000;
    }
}
