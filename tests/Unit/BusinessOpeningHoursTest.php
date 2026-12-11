<?php

namespace Tests\Unit;

use App\Models\Business;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BusinessOpeningHoursTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<string, string>|null, 2: string, 3: bool}>
     */
    public static function cases(): array
    {
        // Wednesday 2 Dec 2026, Melbourne time
        return [
            'no hours entered' => ['auto', null, '10:00', true],
            'inside hours' => ['auto', ['Wednesday' => '09:00 - 17:30'], '10:00', true],
            'dot notation' => ['auto', ['Wednesday' => '9.00-17.30'], '17:00', true],
            'after closing' => ['auto', ['Wednesday' => '09:00 - 17:30'], '18:00', false],
            'day missing' => ['auto', ['Monday' => '09:00 - 17:30'], '10:00', false],
            'marked closed' => ['auto', ['Wednesday' => 'Closed'], '10:00', false],
            'overnight late' => ['auto', ['Wednesday' => '18:00 - 02:00'], '23:30', true],
            'overnight afternoon' => ['auto', ['Wednesday' => '18:00 - 02:00'], '15:00', false],
            'unreadable' => ['auto', ['Wednesday' => 'call us'], '10:00', false],
            'manual open' => ['manual_open', ['Wednesday' => 'Closed'], '03:00', true],
            'manual closed' => ['manual_closed', null, '12:00', false],
        ];
    }

    #[DataProvider('cases')]
    public function test_is_open(string $mode, ?array $hours, string $melbourneTime, bool $expected): void
    {
        Carbon::setTestNow(Carbon::parse("2026-12-02 {$melbourneTime}", 'Australia/Melbourne'));

        $business = new Business(['status_mode' => $mode, 'open_hours' => $hours]);

        $this->assertSame($expected, $business->is_open);
    }

    public function test_hours_are_read_in_melbourne_time_not_utc(): void
    {
        // 10:00 in Melbourne is 23:00 UTC the previous day (Tuesday).
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00', 'Australia/Melbourne')->utc());

        $business = new Business(['status_mode' => 'auto', 'open_hours' => ['Wednesday' => '09:00 - 17:00']]);

        $this->assertTrue($business->is_open);
    }
}
