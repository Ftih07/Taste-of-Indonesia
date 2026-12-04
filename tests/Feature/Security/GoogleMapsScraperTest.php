<?php

namespace Tests\Feature\Security;

use App\Models\ReviewScrapper;
use App\Services\GoogleMapsScraper;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoogleMapsScraperTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function urls(): array
    {
        return [
            'place page' => ['https://www.google.com/maps/place/Warung+Bali/@-37.8,144.9,17z', true],
            'short link' => ['https://maps.app.goo.gl/AbCdEf123', true],
            'not https' => ['http://www.google.com/maps/place/x', false],
            'other site' => ['https://evil.example.com/maps', false],
            'lookalike host' => ['https://www.google.com.evil.com/maps', false],
            'google search, not maps' => ['https://www.google.com/search?q=x', false],
            'quote injection' => ["https://evil.com/');require('child_process').exec('id');//", false],
        ];
    }

    #[DataProvider('urls')]
    public function test_only_google_maps_urls_are_accepted(string $url, bool $allowed): void
    {
        $this->assertSame($allowed, GoogleMapsScraper::isGoogleMapsUrl($url));
    }

    public function test_url_is_passed_as_an_argument_not_as_code(): void
    {
        Process::fake([
            '*' => Process::result(json_encode(['name' => 'Warung Bali', 'rating' => '4.6', 'additionalData' => ['hours' => []]])),
        ]);

        $url = "https://www.google.com/maps/place/Warung+Bali'";
        $record = app(GoogleMapsScraper::class)->scrapeFromUrl($url);

        Process::assertRan(fn (PendingProcess $process) => $process->command === [
            'node',
            resource_path('scripts/google-maps-scraper.cjs'),
            $url,
        ]);
        $this->assertSame('Warung Bali', $record->name);
        $this->assertSame(['hours' => []], $record->additional_data);
    }

    public function test_non_maps_urls_never_start_a_process(): void
    {
        Process::fake();

        $this->assertNull(app(GoogleMapsScraper::class)->scrapeFromUrl('https://evil.example.com/x'));

        Process::assertNothingRan();
        $this->assertSame(0, ReviewScrapper::count());
    }
}
