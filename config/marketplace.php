<?php

return [

    // Opening hours are entered in local time; all listed businesses are in Australia.
    'timezone' => env('MARKETPLACE_TIMEZONE', 'Australia/Melbourne'),

    // Platform fee added to every order (AUD).
    'order_fee' => (float) env('MARKETPLACE_ORDER_FEE', 1.00),

    // Card processing costs passed on to the customer: the charged amount is
    // grossed up so that, after Stripe's fee, the platform receives the order total.
    'card_fee' => [
        'percent' => 0.036,   // 3.6 %
        'gst' => 0.10,        // GST on the percentage fee
        'fixed' => 0.30,      // per charge (AUD)
    ],

    // An authorised order the store hasn't accepted within this many hours is
    // cancelled automatically (orders:expire-unaccepted) and the card hold released.
    'accept_within_hours' => (int) env('MARKETPLACE_ACCEPT_WITHIN_HOURS', 12),

    // cm³ per kg for volumetric (dimensional) weight.
    'volumetric_divisor' => 6000,

    // Distance Matrix results are cached per pair of rounded coordinates.
    'distance_cache_minutes' => 60 * 24,

    // Without a Google Maps key (demo installs) checkout asks for a suburb
    // instead of a map pin, and distance is estimated as the straight line
    // times this factor (roads are rarely straight).
    'road_distance_factor' => 1.3,
    'fallback_suburbs' => [
        'Melbourne CBD VIC 3000' => [-37.8136, 144.9631],
        'Carlton VIC 3053' => [-37.8001, 144.9671],
        'Richmond VIC 3121' => [-37.8183, 144.9980],
        'St Kilda VIC 3182' => [-37.8676, 144.9809],
        'Footscray VIC 3011' => [-37.8000, 144.9000],
        'Brunswick VIC 3056' => [-37.7670, 144.9620],
        'Box Hill VIC 3128' => [-37.8190, 145.1220],
        'Clayton VIC 3168' => [-37.9150, 145.1290],
        'Sydney NSW 2000' => [-33.8688, 151.2093],
        'Canberra ACT 2601' => [-35.2809, 149.1300],
    ],
];
