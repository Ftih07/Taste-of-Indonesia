<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://fixed.example/auth/google/callback',
        ]);
    }

    public function test_the_google_callback_follows_the_host_the_visitor_is_on(): void
    {
        foreach (['http://localhost', 'http://tunnel.example'] as $root) {
            $location = $this->get($root.'/auth/google')->assertRedirect()->headers->get('Location');

            $this->assertStringStartsWith('https://accounts.google.com/', $location);
            parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
            $this->assertSame($root.'/auth/google/callback', $query['redirect_uri']);
        }
    }
}
