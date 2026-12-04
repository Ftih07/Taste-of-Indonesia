<?php

namespace Tests\Feature\Security;

use App\Models\Business;
use App\Models\Order;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    /**
     * Every download that exposes data across businesses.
     *
     * @return array<string, array{0: string}>
     */
    public static function adminDownloads(): array
    {
        return [
            'orders' => ['/export/orders'],
            'payouts' => ['/export/payouts'],
            'revenue' => ['/export/revenue'],
            'chat messages' => ['/export/messages'],
            'businesses xlsx' => ['/export-businesses'],
            'businesses pdf' => ['/export-businesses-pdf'],
            'all businesses pdf' => ['/businesses/export-all-pdf'],
            'businesses word zip' => ['/export-businesses-word-zip'],
        ];
    }

    #[DataProvider('adminDownloads')]
    public function test_guests_are_sent_to_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('testimonial.login'));
    }

    #[DataProvider('adminDownloads')]
    public function test_customers_and_sellers_are_forbidden(string $url): void
    {
        [$seller] = $this->seller();

        $this->actingAs($this->customer())->get($url)->assertForbidden();
        $this->actingAs($seller)->get($url)->assertForbidden();
    }

    public function test_admins_can_download_exports(): void
    {
        Order::factory()->create();

        $this->actingAs($this->admin());

        foreach (['/export/orders', '/export/messages', '/export-businesses'] as $url) {
            $this->get($url)->assertOk()->assertDownload();
        }
    }

    public function test_single_business_pdf_requires_admin(): void
    {
        $business = Business::factory()->create();

        $this->actingAs($this->customer())
            ->get(route('export-business.pdf.single', $business->id))
            ->assertForbidden();
    }

    public function test_admin_panel_is_role_based(): void
    {
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }
}
