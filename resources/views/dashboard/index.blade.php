<x-layouts.dashboard title="Overview">
    @php
        $hour = now(config('marketplace.timezone'))->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $maxRevenue = max($chart->max('revenue'), 1);
        $tiles = [
            ['Revenue this month', 'A$'.number_format($stats['revenue'][0], 2), $stats['revenue'][1], 'fa-sack-dollar', 'bg-emerald-50 text-emerald-600'],
            ['Orders this month', number_format($stats['orders'][0]), $stats['orders'][1], 'fa-receipt', 'bg-brand-50 text-brand-600'],
            ['Items sold', number_format($stats['items'][0]), $stats['items'][1], 'fa-bowl-food', 'bg-sky-50 text-sky-600'],
        ];
    @endphp

    @php $firstName = str_contains((string) auth()->user()->name, '@') ? null : explode(' ', trim((string) auth()->user()->name))[0]; @endphp
    <x-dashboard.header :title="$greeting.($firstName ? ', '.$firstName : '')" subtitle="Here's how {{ $business->name }} is doing.">
        <x-slot:actions>
            <a href="{{ route('dashboard.product.create') }}" class="btn-primary"><i class="fa-solid fa-plus"></i>Add product</a>
        </x-slot:actions>
    </x-dashboard.header>

    @include('dashboard.partials.onboarding')

    @if ($newOrders->isNotEmpty())
        <section class="mb-8 rounded-2xl bg-brand-500 p-6 text-white shadow-card">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold">{{ $newOrders->count() }} new {{ Str::plural('order', $newOrders->count()) }} to accept</h2>
                    <p class="mt-1 text-sm text-white/80">The customer's card is authorised. Accept to charge it, or reject to release it.</p>
                </div>
                <a href="{{ route('dashboard.orders', ['status' => 'waiting']) }}" class="btn bg-white text-brand-700 hover:bg-brand-50">Review orders</a>
            </div>
            <ul class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($newOrders->take(6) as $order)
                    <li class="min-w-0">
                        <a href="{{ route('dashboard.orders.show', $order->id) }}" class="flex items-center justify-between gap-3 rounded-xl bg-white/10 px-4 py-3 text-sm transition hover:bg-white/20">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold">#{{ $order->order_number }}</span>
                                <span class="block truncate text-white/75">{{ $order->user->name ?? 'Customer' }} · {{ $order->delivery_option === 'pickup' ? 'Pickup' : 'Delivery' }}</span>
                            </span>
                            <span class="shrink-0 font-semibold">A${{ number_format($order->total_price - $order->order_fee, 2) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Key numbers --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="This month">
        @foreach ($tiles as [$label, $value, $growth, $icon, $tone])
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <span class="grid h-10 w-10 place-items-center rounded-xl {{ $tone }}"><i class="fa-solid {{ $icon }}"></i></span>
                    @if ($growth !== null)
                        <span @class(['badge', 'bg-emerald-50 text-emerald-700' => $growth >= 0, 'bg-red-50 text-red-700' => $growth < 0])
                              title="Compared with last month">
                            <i class="fa-solid {{ $growth >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }} text-[10px]"></i>{{ number_format(abs($growth), 0) }}%
                        </span>
                    @endif
                </div>
                <p class="mt-4 text-sm text-ink-muted">{{ $label }}</p>
                <p class="font-display text-2xl font-bold">{{ $value }}</p>
            </div>
        @endforeach
        <div class="card p-5">
            <div class="flex items-center justify-between">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-saffron/20 text-amber-600"><i class="fa-solid fa-star"></i></span>
                <a href="{{ route('dashboard.testimonial') }}" class="text-xs font-semibold text-brand-600 hover:underline">See reviews</a>
            </div>
            <p class="mt-4 text-sm text-ink-muted">Average rating</p>
            <p class="font-display text-2xl font-bold">
                {{ $rating['average'] ? number_format($rating['average'], 1) : '—' }}
                <span class="font-sans text-sm font-normal text-ink-muted">from {{ $rating['count'] }} {{ Str::plural('review', $rating['count']) }}</span>
            </p>
        </div>
    </section>

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        {{-- Monthly revenue --}}
        <section class="card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold">Revenue by month</h2>
                    <p class="text-sm text-ink-muted">Your payout from accepted orders, after the platform fee.</p>
                </div>
                <div class="flex rounded-full bg-sand p-1 text-sm" role="group" aria-label="Year">
                    @foreach ($years as $y)
                        <a href="{{ route('dashboard', ['year' => $y]) }}" @class(['rounded-full px-3 py-1 font-semibold transition', 'bg-white shadow-sm' => $y === $year, 'text-ink-muted hover:text-ink' => $y !== $year])
                           @if ($y === $year) aria-current="true" @endif>{{ $y }}</a>
                    @endforeach
                </div>
            </div>

            <div class="relative mt-6 flex h-56 items-end gap-1.5 sm:gap-3" aria-hidden="true">
                @if ($chart->sum('orders') === 0)
                    <p class="absolute inset-0 grid place-items-center text-sm text-ink-muted">No accepted orders in {{ $year }} yet.</p>
                @endif
                @foreach ($chart as $month)
                    <div class="group relative flex h-full flex-1 flex-col justify-end">
                        <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-ink px-2.5 py-1.5 text-xs text-white group-hover:block">
                            A${{ number_format($month['revenue'], 2) }} · {{ $month['orders'] }} {{ Str::plural('order', $month['orders']) }}
                        </div>
                        <div @class(['w-full rounded-t-lg transition', 'bg-brand-500 group-hover:bg-brand-600' => $month['revenue'] > 0, 'bg-sand' => $month['revenue'] <= 0])
                             style="height: {{ $month['revenue'] > 0 ? max(4, $month['revenue'] / $maxRevenue * 100) : 2 }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-1.5 text-center text-[11px] text-ink-muted sm:gap-3" aria-hidden="true">
                @foreach ($chart as $month)
                    <span class="flex-1">{{ $month['label'] }}</span>
                @endforeach
            </div>

            <table class="sr-only">
                <caption>Revenue and orders by month in {{ $year }}</caption>
                <thead><tr><th>Month</th><th>Revenue</th><th>Orders</th></tr></thead>
                <tbody>
                    @foreach ($chart as $month)
                        <tr><td>{{ $month['label'] }}</td><td>A${{ number_format($month['revenue'], 2) }}</td><td>{{ $month['orders'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-ink/5 pt-4 text-sm">
                <p class="text-ink-muted">{{ $year }}: <span class="font-semibold text-ink">A${{ number_format($chart->sum('revenue'), 2) }}</span> from {{ $chart->sum('orders') }} {{ Str::plural('order', $chart->sum('orders')) }}</p>
                <a href="{{ route('dashboard.export', ['year' => $year]) }}" class="btn-secondary !px-4 !py-1.5 text-xs"><i class="fa-solid fa-file-excel"></i>Export {{ $year }} (.xlsx)</a>
            </div>
        </section>

        {{-- Best sellers --}}
        <section class="card p-6">
            <h2 class="text-xl font-bold">Best sellers</h2>
            <p class="text-sm text-ink-muted">This month</p>
            <ol class="mt-4 space-y-3">
                @forelse ($bestSellers as $item)
                    <li class="flex items-center gap-3">
                        <span @class(['grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-bold', 'bg-brand-500 text-white' => $loop->first, 'bg-sand text-ink-soft' => ! $loop->first])>{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $item->product->name ?? 'Deleted product' }}</p>
                            <p class="text-xs text-ink-muted">{{ $item->total_sold }} sold</p>
                        </div>
                        <span class="text-sm font-semibold">A${{ number_format($item->revenue, 2) }}</span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-ink-muted">No sales yet this month.</li>
                @endforelse
            </ol>
        </section>
    </div>

    {{-- Recent activity --}}
    <section class="card mt-6 p-6">
        <h2 class="text-xl font-bold">Recent activity</h2>
        <ul class="mt-4 divide-y divide-ink/5">
            @forelse ($activities as $activity)
                @php
                    [$icon, $tone] = match ($activity->type) {
                        'order' => ['fa-receipt', 'bg-emerald-50 text-emerald-600'],
                        'payout' => ['fa-building-columns', 'bg-sky-50 text-sky-600'],
                        'product' => ['fa-utensils', 'bg-brand-50 text-brand-600'],
                        'testimonial', 'review' => ['fa-star', 'bg-saffron/20 text-amber-600'],
                        default => ['fa-circle-info', 'bg-sand text-ink-soft'],
                    };
                @endphp
                <li class="flex items-start gap-3 py-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $tone }}"><i class="fa-solid {{ $icon }} text-sm"></i></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $activity->title }}</p>
                        <p class="text-sm text-ink-muted">{{ $activity->description }}</p>
                    </div>
                    <time class="shrink-0 text-xs text-ink-muted" datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-ink-muted">Nothing here yet. New orders, product changes and reviews show up here.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.dashboard>
