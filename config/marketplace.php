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
];
