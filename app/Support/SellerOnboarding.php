<?php

namespace App\Support;

use App\Models\Business;

/**
 * The setup steps a new seller works through before their store is ready
 * for customers. Shown on the seller dashboard until every step is done.
 */
class SellerOnboarding
{
    /**
     * @return list<array{label: string, hint: string, done: bool, url: string}>
     */
    public static function steps(Business $business): array
    {
        return [
            [
                'label' => 'Complete your business profile',
                'hint' => 'Logo, description, address, contact and opening hours.',
                'done' => filled($business->logo) && filled($business->description) && filled($business->address)
                    && ! empty($business->contact) && ! empty($business->open_hours),
                'url' => route('dashboard.business'),
            ],
            [
                'label' => 'Pin your location on the map',
                'hint' => 'Needed to calculate delivery distance and show you on the map.',
                'done' => $business->is_virtual || ($business->latitude !== null && $business->longitude !== null),
                'url' => route('dashboard.business'),
            ],
            [
                'label' => 'Choose delivery and pickup options',
                'hint' => 'Turn on pickup and/or delivery and set your delivery fee.',
                'done' => (bool) ($business->supports_delivery || $business->supports_pickup),
                'url' => route('dashboard.orders.shipping'),
            ],
            [
                'label' => 'Add a product for sale',
                'hint' => 'Customers can order once at least one product is on sale.',
                'done' => $business->products()->where('is_sell', true)->exists(),
                'url' => route('dashboard.product'),
            ],
            [
                'label' => 'Add your bank account',
                'hint' => 'Where we transfer what you earn from orders.',
                'done' => $business->hasPayoutDetails(),
                'url' => route('dashboard.payouts'),
            ],
        ];
    }

    public static function isComplete(Business $business): bool
    {
        return collect(self::steps($business))->every(fn (array $step) => $step['done']);
    }
}
