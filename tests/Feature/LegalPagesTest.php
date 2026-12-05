<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_pages_render_with_placeholders_until_the_operator_is_configured(): void
    {
        config(['legal.entity' => null, 'legal.abn' => null, 'legal.email' => null, 'legal.address' => null]);

        foreach (['legal.terms', 'legal.privacy', 'legal.refunds'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('[Business name]')->assertSee('Draft');
        }

        config(['legal.entity' => 'Rasa Pty Ltd', 'legal.abn' => '12 345 678 901', 'legal.email' => 'help@rasa.test', 'legal.address' => 'PO Box 1, Melbourne VIC 3000']);

        $this->get(route('legal.terms'))->assertOk()
            ->assertSee('Rasa Pty Ltd')
            ->assertSee('12 345 678 901')
            ->assertSee('mailto:help@rasa.test', false)
            ->assertDontSee('[Business name]')
            ->assertDontSee('Draft');
    }

    public function test_pages_state_how_payment_and_refunds_actually_work(): void
    {
        config(['marketplace.accept_within_hours' => 12, 'marketplace.order_fee' => 1.0]);

        $this->get(route('legal.refunds'))->assertSee('within 12 hours')->assertSee('full refund automatically');
        $this->get(route('legal.terms'))->assertSee('A$1.00 per order', false)->assertSee('authorised, not charged');
    }

    public function test_footer_register_and_sitemap_link_to_them(): void
    {
        $this->get(route('home'))->assertSee(route('legal.privacy'));
        $this->get(route('register'))->assertSee(route('legal.terms'));
        $this->get(route('sitemap'))->assertSee(route('legal.refunds'));
    }
}
