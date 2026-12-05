<?php

namespace Tests\Feature;

use App\Filament\Widgets\UserActivityChart;
use App\Models\TrafficLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrafficTrackingTest extends TestCase
{
    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0 Safari/537.36';

    public function test_page_views_by_people_are_recorded(): void
    {
        $this->withHeader('User-Agent', self::BROWSER)->get('/news')->assertOk();

        $this->assertSame(1, TrafficLog::count());
        $this->assertStringEndsWith('/news', TrafficLog::sole()->url);
    }

    public function test_noise_is_not_recorded(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/news');
        $this->withHeader('User-Agent', self::BROWSER)->getJson('/api/nearby-businesses');
        $this->withHeader('User-Agent', self::BROWSER)->get('/up');
        $this->withHeader('User-Agent', self::BROWSER)->get('/admin/login');
        $this->withHeader('User-Agent', self::BROWSER)->get('/does-not-exist');
        $this->withHeader('User-Agent', self::BROWSER)->post('/login', ['username' => 'x', 'password' => 'y']);

        $this->assertSame(0, TrafficLog::count());
    }

    public function test_activity_heatmap_groups_visits_in_one_query(): void
    {
        Carbon::setTestNow('2026-12-02 10:30:00'); // a Wednesday
        TrafficLog::insert(array_fill(0, 3, ['ip_address' => '1.1.1.1', 'url' => '/', 'user_agent' => 'x', 'created_at' => now(), 'updated_at' => now()]));
        TrafficLog::insert(['ip_address' => '1.1.1.1', 'url' => '/', 'user_agent' => 'x', 'created_at' => now()->subWeeks(5), 'updated_at' => now()]);

        DB::enableQueryLog();
        $grid = (new UserActivityChart)->visitsByWeekdayAndHour();

        $this->assertCount(1, DB::getQueryLog());
        $this->assertSame(3, $grid[3][10]);
        $this->assertSame(3, array_sum(array_map('array_sum', $grid)));
    }

    public function test_heatmap_options_fit_inside_an_html_attribute(): void
    {
        // Filament renders RawJs options inside x-data="…"; a double quote cut the script short.
        $options = (fn () => $this->getOptions())->call(new UserActivityChart);

        $this->assertStringNotContainsString('"', (string) $options);
        $this->assertStringContainsString("'Sunday'", (string) $options);
    }
}
