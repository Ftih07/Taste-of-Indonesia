<?php

/*
 * Who operates the marketplace, for the Terms, Privacy and Refund pages.
 * Empty values show a highlighted placeholder on those pages, so fill all
 * four in production (and have the pages reviewed by a lawyer).
 */
return [
    'entity' => env('LEGAL_ENTITY_NAME'),       // e.g. "Taste of Indonesia Pty Ltd"
    'abn' => env('LEGAL_ABN'),                  // Australian Business Number
    'email' => env('LEGAL_CONTACT_EMAIL'),      // for privacy, refund and legal questions
    'address' => env('LEGAL_POSTAL_ADDRESS'),
    'state' => env('LEGAL_GOVERNING_STATE', 'Victoria'),
    'updated' => '2026-12-05',                  // change when the wording changes
];
