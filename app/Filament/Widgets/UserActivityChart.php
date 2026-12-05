<?php

namespace App\Filament\Widgets;

use App\Models\TrafficLog;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/**
 * "Punch card" of visits by weekday and hour over the last four weeks:
 * bubble size and colour grow with the number of visits.
 */
class UserActivityChart extends ChartWidget
{
    protected static ?string $heading = '🔥 User Activity Heatmap';

    protected static ?string $description = 'Visits by hour and day of the week (last 4 weeks)';

    protected static ?int $sort = 6;

    protected static ?string $pollingInterval = '300s';

    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    /**
     * @return array<int, array<int, int>> [weekday 0 (Sunday)..6][hour 0..23] => visits
     */
    public function visitsByWeekdayAndHour(): array
    {
        $grid = array_fill(0, 7, array_fill(0, 24, 0));

        TrafficLog::query()
            ->where('created_at', '>=', now()->subWeeks(4))
            ->selectRaw('DAYOFWEEK(created_at) - 1 as weekday, HOUR(created_at) as hour, COUNT(*) as visits')
            ->groupBy('weekday', 'hour')
            ->toBase()
            ->get()
            ->each(function ($row) use (&$grid) {
                $grid[(int) $row->weekday][(int) $row->hour] = (int) $row->visits;
            });

        return $grid;
    }

    protected function getData(): array
    {
        $grid = $this->visitsByWeekdayAndHour();
        $max = max(1, max(array_map('max', $grid)));

        $points = [];
        $colors = [];

        foreach ($grid as $weekday => $hours) {
            foreach ($hours as $hour => $visits) {
                $intensity = $visits / $max;
                $points[] = ['x' => $hour, 'y' => $weekday, 'r' => $visits > 0 ? 3 + round(12 * $intensity, 1) : 0, 'v' => $visits];
                $colors[] = self::color($intensity);
            }
        }

        return [
            'datasets' => [[
                'label' => 'Visits',
                'data' => $points,
                'backgroundColor' => $colors,
                // Filament sets a chart-wide pointBackgroundColor that wins over backgroundColor.
                'pointBackgroundColor' => $colors,
                'borderWidth' => 0,
            ]],
        ];
    }

    protected function getType(): string
    {
        return 'bubble';
    }

    protected function getOptions(): RawJs
    {
        // Filament prints these options inside a double-quoted HTML attribute, so the
        // script must not contain double quotes (json_encode would break the widget).
        $days = "['".implode("', '", self::DAYS)."']";

        return RawJs::make(<<<JS
            {
                aspectRatio: 2,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => {$days}[context.raw.y] + ' ' + String(context.raw.x).padStart(2, '0') + ':00 → ' + context.raw.v + ' visits',
                        },
                    },
                },
                scales: {
                    x: {
                        min: -0.5, max: 23.5,
                        afterBuildTicks: (axis) => { axis.ticks = [0, 3, 6, 9, 12, 15, 18, 21].map((value) => ({ value })) },
                        ticks: { callback: (value) => String(value).padStart(2, '0') + ':00' },
                        title: { display: true, text: 'Hour' },
                    },
                    y: {
                        min: -0.5, max: 6.5, reverse: true,
                        afterBuildTicks: (axis) => { axis.ticks = [0, 1, 2, 3, 4, 5, 6].map((value) => ({ value })) },
                        ticks: { callback: (value) => {$days}[value].slice(0, 3) },
                    },
                },
            }
        JS);
    }

    private static function color(float $intensity): string
    {
        return match (true) {
            $intensity > 0.8 => 'rgba(239, 68, 68, 0.9)',
            $intensity > 0.6 => 'rgba(245, 158, 11, 0.8)',
            $intensity > 0.4 => 'rgba(34, 197, 94, 0.7)',
            $intensity > 0.2 => 'rgba(59, 130, 246, 0.6)',
            default => 'rgba(156, 163, 175, 0.4)',
        };
    }
}
