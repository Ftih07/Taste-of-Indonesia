<?php

namespace App\Services\Checkout;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Driving distance between two points (Google Distance Matrix API), or an
 * estimate from the straight-line distance when no Maps key is configured.
 */
class DistanceMatrix
{
    private const ENDPOINT = 'https://maps.googleapis.com/maps/api/distancematrix/json';

    /**
     * @throws DistanceUnavailable
     */
    public function kilometres(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        if (blank(config('services.google_maps.key'))) {
            return self::estimate($fromLat, $fromLng, $toLat, $toLng);
        }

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

    /**
     * Great-circle distance times the road factor, rounded to 0.1 km.
     */
    public static function estimate(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($toLat - $fromLat);
        $dLng = deg2rad($toLng - $fromLng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($dLng / 2) ** 2;
        $straight = 2 * $earthRadiusKm * asin(min(1, sqrt($a)));

        return round($straight * (float) config('marketplace.road_distance_factor'), 1);
    }
}
