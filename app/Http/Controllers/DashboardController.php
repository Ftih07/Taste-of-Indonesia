<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Exports\RevenueExport;
use App\Models\Activity;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Testimonial;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class DashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        $business = auth()->user()->business;

        if (! $business) {
            return redirect()->route('home')->with('error', 'You don\'t have a business yet.');
        }

        $thisMonth = now()->startOfMonth();
        $current = $this->monthStats($business->id, $thisMonth);
        $previous = $this->monthStats($business->id, $thisMonth->copy()->subMonth());

        $years = range(now()->year, now()->year - 2);
        $year = in_array($request->integer('year'), $years, true) ? $request->integer('year') : now()->year;

        // Revenue and order count per month of the chosen year, in one query.
        $monthly = Order::valid()
            ->where('business_id', $business->id)
            ->whereYear('order_date', $year)
            ->selectRaw('MONTH(order_date) as month, COUNT(*) as orders, SUM(total_price - order_fee) as revenue')
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        $chart = collect(range(1, 12))->map(fn (int $month) => [
            'label' => Carbon::create($year, $month)->format('M'),
            'revenue' => round((float) ($monthly[$month]->revenue ?? 0), 2),
            'orders' => (int) ($monthly[$month]->orders ?? 0),
        ]);

        $bestSellers = OrderItem::select('product_id', DB::raw('SUM(quantity) as total_sold'), DB::raw('SUM(total_price) as revenue'))
            ->whereHas('order', fn ($q) => $q->valid()
                ->where('business_id', $business->id)
                ->where('order_date', '>=', $thisMonth))
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->with(['product' => fn ($q) => $q->withTrashed()->select('id', 'name', 'image')])
            ->limit(5)
            ->get();

        // Paid orders the seller still has to accept or reject.
        $newOrders = Order::with('user:id,name')
            ->where('business_id', $business->id)
            ->where('delivery_status', DeliveryStatus::Waiting->value)
            ->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Pending->value))
            ->latest()
            ->get();

        $ratings = Testimonial::where('business_id', $business->id)->toBase()->selectRaw('AVG(rating) as average, COUNT(*) as total')->first();

        return view('dashboard.index', [
            'business' => $business,
            'stats' => [
                'revenue' => [$current['revenue'], self::growth($current['revenue'], $previous['revenue'])],
                'orders' => [$current['orders'], self::growth($current['orders'], $previous['orders'])],
                'items' => [$current['items'], self::growth($current['items'], $previous['items'])],
            ],
            'rating' => ['average' => $ratings->total ? (float) $ratings->average : null, 'count' => (int) $ratings->total],
            'chart' => $chart,
            'year' => $year,
            'years' => $years,
            'bestSellers' => $bestSellers,
            'newOrders' => $newOrders,
            'activities' => Activity::where('business_id', $business->id)->latest()->take(8)->get(),
        ]);
    }

    /**
     * Net revenue, order count and items sold for the month starting at $start.
     *
     * @return array{revenue: float, orders: int, items: int}
     */
    private function monthStats(int $businessId, Carbon $start): array
    {
        $range = [$start, $start->copy()->endOfMonth()];

        $orders = Order::valid()
            ->where('business_id', $businessId)
            ->whereBetween('order_date', $range)
            ->toBase()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(total_price - order_fee), 0) as revenue')
            ->first();

        $items = OrderItem::whereHas('order', fn ($q) => $q->valid()
            ->where('business_id', $businessId)
            ->whereBetween('order_date', $range))
            ->sum('quantity');

        return ['revenue' => (float) $orders->revenue, 'orders' => (int) $orders->total, 'items' => (int) $items];
    }

    /**
     * Change against last month in percent, or null when there is nothing to compare with.
     */
    private static function growth(float|int $current, float|int $previous): ?float
    {
        return $previous > 0 ? ($current - $previous) / $previous * 100 : null;
    }

    public function export(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (! $business) {
            return redirect()->route('home')->with('error', "You don't have a business yet.");
        }

        $request->validate([
            'year' => 'nullable|integer|min:2000|max:2100',
            'from' => 'nullable|date',
            'until' => 'nullable|date|after_or_equal:from',
        ]);

        // Optional ?from=YYYY-MM-DD&until=YYYY-MM-DD; otherwise the whole year.
        $year = (int) $request->input('year', now()->year);
        $from = $request->input('from');
        $until = $request->input('until');

        // Fallback: kalau from/until kosong, pakai full year
        if (! $from || ! $until) {
            $from = Carbon::create($year, 1, 1)->toDateString();
            $until = Carbon::create($year, 12, 31)->toDateString();
        }

        $filename = "revenue-report_{$from}_to_{$until}.xlsx";

        // Kirim 3 argumen + (opsional) businessName buat header
        return Excel::download(
            new RevenueExport($business->id, $from, $until, $business->name ?? null),
            $filename
        );
    }
}
