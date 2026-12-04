@php
    $statusStyles = [
        'waiting' => ['bg-yellow-500', '⏳', true],
        'confirmed' => ['bg-blue-500', '✅', true],
        'assigned' => ['bg-indigo-500', '🛵', true],
        'on_delivery' => ['bg-purple-500', '🚚', true],
        'delivered' => ['bg-green-500', '📦', false],
        'canceled' => ['bg-red-500', '❌', false],
    ];
    $statCards = [
        ['Pending', $stats['pending'], 'fa-clock', 'from-blue-50 to-blue-100 border-blue-200', 'bg-blue-500', 'text-blue-600', 'text-blue-800'],
        ['Processing', $stats['processing'], 'fa-circle-info', 'from-yellow-50 to-yellow-100 border-yellow-200', 'bg-yellow-500', 'text-yellow-600', 'text-yellow-800'],
        ['On Delivery', $stats['on_delivery'], 'fa-truck', 'from-purple-50 to-purple-100 border-purple-200', 'bg-purple-500', 'text-purple-600', 'text-purple-800'],
        ['Delivered', $stats['delivered'], 'fa-check', 'from-green-50 to-green-100 border-green-200', 'bg-green-500', 'text-green-600', 'text-green-800'],
    ];
    $field = 'w-full rounded-xl border-2 border-orange-200 bg-white px-3 py-2 text-sm transition focus:border-orange-400 focus:ring-2 focus:ring-orange-200';
@endphp

<x-layouts.public title="My Orders">
    <div class="-mb-24 bg-gradient-to-br from-orange-50 via-amber-50 to-orange-100 pb-24">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            {{-- Header --}}
            <header class="mx-auto max-w-2xl rounded-3xl bg-white px-6 py-8 text-center shadow-xl">
                <h1 class="flex items-center justify-center gap-4 font-sans text-4xl font-bold text-orange-700">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-gradient-to-br from-orange-500 to-orange-600 text-xl text-white shadow-lg"><i class="fa-solid fa-bag-shopping"></i></span>
                    My Orders
                </h1>
                <div class="mt-5 flex items-center justify-center gap-2" aria-hidden="true">
                    <span class="h-2 w-2 rounded-full bg-orange-400"></span><span class="h-0.5 w-12 bg-orange-400"></span>
                    <span class="h-3 w-3 rounded-full bg-orange-500"></span><span class="h-0.5 w-12 bg-orange-400"></span>
                    <span class="h-2 w-2 rounded-full bg-orange-400"></span>
                </div>
                <p class="mt-4 text-ink-soft">Track your delicious Indonesian cuisine orders</p>
            </header>

            @if (! $hasOrders)
                <div class="mx-auto mt-10 max-w-xl rounded-3xl bg-white p-10 text-center shadow-xl">
                    <span class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-orange-100 text-3xl text-orange-500"><i class="fa-solid fa-bag-shopping"></i></span>
                    <h2 class="mt-6 font-sans text-2xl font-bold">No Orders Yet</h2>
                    <p class="mt-2 text-ink-muted">You haven't placed any orders yet. Start exploring our delicious Indonesian cuisine and create your first culinary adventure!</p>
                    <a href="{{ route('tokorestoran') }}" class="btn-primary mt-6">Start Ordering</a>
                </div>
            @else
                {{-- Filters --}}
                <form method="GET" action="{{ route('orders.index') }}" class="mt-10 rounded-3xl bg-white p-6 shadow-xl">
                    <h2 class="flex items-center gap-3 font-sans text-lg font-bold">
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-gradient-to-br from-orange-500 to-orange-600 text-sm text-white"><i class="fa-solid fa-filter"></i></span>
                        Filter Orders
                    </h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="block text-xs font-semibold text-ink-soft"><i class="fa-regular fa-circle-check mr-1"></i>Status
                            <select name="status" class="{{ $field }} mt-1">
                                <option value="">All Status</option>
                                @foreach (App\Enums\DeliveryStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $statusStyles[$status->value][1] }} {{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-xs font-semibold text-ink-soft"><i class="fa-regular fa-calendar mr-1"></i>From Date
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="{{ $field }} mt-1">
                        </label>
                        <label class="block text-xs font-semibold text-ink-soft"><i class="fa-regular fa-calendar mr-1"></i>To Date
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="{{ $field }} mt-1">
                        </label>
                        <label class="block text-xs font-semibold text-ink-soft"><i class="fa-solid fa-magnifying-glass mr-1"></i>Product Name
                            <input type="text" name="product" value="{{ request('product') }}" placeholder="Search product..." class="{{ $field }} mt-1">
                        </label>
                        <label class="block text-xs font-semibold text-ink-soft">🚚 Delivery Option
                            <select name="delivery_option" class="{{ $field }} mt-1">
                                <option value="">All Options</option>
                                <option value="pickup" @selected(request('delivery_option') === 'pickup')>🏪 Pickup</option>
                                <option value="delivery" @selected(request('delivery_option') === 'delivery')>🚚 Delivery</option>
                            </select>
                        </label>
                        <label class="block text-xs font-semibold text-ink-soft">💳 Payment Status
                            <select name="payment_status" class="{{ $field }} mt-1">
                                <option value="">All Payments</option>
                                <option value="paid" @selected(request('payment_status') === 'paid')>✅ Paid</option>
                                <option value="pending" @selected(request('payment_status') === 'pending')>⏳ Awaiting store</option>
                                <option value="failed" @selected(request('payment_status') === 'failed')>💸 Failed / canceled</option>
                            </select>
                        </label>
                        <label class="block text-xs font-semibold text-ink-soft">🔎 Order Number
                            <input type="text" name="order_number" value="{{ request('order_number') }}" placeholder="Search by order number..." class="{{ $field }} mt-1">
                        </label>
                    </div>
                    <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-orange-100 pt-5">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-2.5 font-semibold text-white shadow-lg hover:from-orange-600 hover:to-orange-700">
                            <i class="fa-solid fa-filter"></i>Apply Filter
                        </button>
                        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-gray-200 px-6 py-2.5 font-semibold text-gray-800 hover:bg-gray-300">
                            <i class="fa-solid fa-rotate"></i>Reset
                        </a>
                    </div>
                </form>

                {{-- Stats --}}
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($statCards as [$label, $count, $icon, $card, $iconBg, $labelColor, $countColor])
                        <div class="flex items-center gap-4 rounded-2xl border bg-gradient-to-br p-5 {{ $card }}">
                            <span class="grid h-11 w-11 place-items-center rounded-full text-white {{ $iconBg }}"><i class="fa-solid {{ $icon }}"></i></span>
                            <div>
                                <p class="text-sm font-medium {{ $labelColor }}">{{ $label }}</p>
                                <p class="text-2xl font-bold {{ $countColor }}">{{ $count }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($orders->isEmpty())
                    <div class="mx-auto mt-10 max-w-xl rounded-3xl bg-white p-10 text-center shadow-xl">
                        <span class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-orange-100 text-3xl text-orange-500"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <h2 class="mt-6 font-sans text-2xl font-bold">No Orders Found</h2>
                        <p class="mt-2 text-ink-muted">We couldn’t find any orders matching your current filters. Try adjusting them or clear all filters to see more results.</p>
                        <a href="{{ route('orders.index') }}" class="btn-primary mt-6">Clear All Filters</a>
                    </div>
                @else
                    <div class="mt-6 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($orders as $order)
                            @php [$badgeBg, $badgeIcon, $pulse] = $statusStyles[$order->delivery_status] ?? ['bg-gray-500', '❓', false]; @endphp
                            <article class="flex flex-col overflow-hidden rounded-3xl bg-white shadow-xl" x-data="{ reviewing: @js((int) old('order_id') === $order->id && $errors->any()) }">
                                <header class="relative overflow-hidden bg-gradient-to-br from-orange-500 to-orange-600 p-5 text-white">
                                    <span class="absolute -bottom-6 -right-6 h-16 w-16 rounded-full bg-white/10" aria-hidden="true"></span>
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-start gap-3">
                                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white text-ink"><i class="fa-solid fa-bag-shopping"></i></span>
                                            <div>
                                                <h2 class="font-sans font-bold">Order {{ $order->order_number }}</h2>
                                                <p class="text-xs text-white/80"><i class="fa-regular fa-clock mr-1"></i>{{ $order->created_at->format('d M Y H:i') }}</p>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-2xl font-bold">A${{ number_format($order->gross_price, 2) }}</p>
                                            <span class="mt-1 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $badgeBg }}">
                                                <span>{{ $badgeIcon }}</span>
                                                @if ($pulse)<span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white"></span>@endif
                                                {{ App\Enums\DeliveryStatus::tryFrom($order->delivery_status)?->label() ?? ucfirst($order->delivery_status) }}
                                            </span>
                                        </div>
                                    </div>
                                </header>

                                <div class="flex flex-1 flex-col p-5">
                                    <h3 class="flex items-center gap-2 font-sans font-bold">
                                        <span class="grid h-7 w-7 place-items-center rounded-full bg-gradient-to-br from-orange-400 to-orange-500 text-xs text-white"><i class="fa-solid fa-box"></i></span>
                                        Ordered Items
                                    </h3>
                                    <ul class="mt-4 space-y-3">
                                        @foreach ($order->items as $item)
                                            <li class="flex items-center gap-3 rounded-xl border border-orange-100 bg-gradient-to-r from-orange-50 to-amber-50 p-3">
                                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-orange-400 to-orange-500 text-white"><i class="fa-solid fa-utensils text-sm"></i></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate font-semibold">{{ $item->product->name ?? 'Unknown Product' }}</p>
                                                    <p class="text-xs text-ink-muted">{{ $order->business->name ?? '-' }}</p>
                                                </div>
                                                <span class="rounded-lg bg-orange-500 px-2.5 py-1 text-xs font-bold text-white">x{{ $item->quantity }}</span>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="mt-auto flex flex-wrap gap-3 pt-5">
                                        <a href="{{ route('orders.tracking', $order) }}" class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-orange-600 px-5 py-3 text-sm font-bold text-white shadow-lg hover:from-orange-600 hover:to-orange-700">
                                            <i class="fa-solid fa-location-dot"></i>View Tracking
                                        </a>
                                        @if ($order->delivery_status === 'delivered')
                                            @if ($order->testimonial)
                                                <span class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-green-100 px-5 py-3 text-sm font-bold text-green-700">
                                                    <i class="fa-solid fa-circle-check"></i>Already Reviewed
                                                </span>
                                            @else
                                                <button type="button" @click="reviewing = true" class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-yellow-400 to-amber-500 px-5 py-3 text-sm font-bold text-white shadow-lg hover:brightness-105">
                                                    <i class="fa-solid fa-star"></i>Give Review
                                                </button>
                                                @include('orders.partials.review-modal', ['order' => $order])
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($orders->hasPages())
                        <nav class="mt-8 rounded-3xl bg-white p-6 shadow-xl" aria-label="Order pages">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 place-items-center rounded-full bg-gradient-to-br from-orange-500 to-orange-600 text-sm text-white"><i class="fa-regular fa-file"></i></span>
                                    <div>
                                        <p class="font-bold">Page Navigation</p>
                                    </div>
                                </div>
                                <p class="text-xl font-bold text-orange-600">{{ $orders->currentPage() }} / {{ $orders->lastPage() }}</p>
                            </div>
                            <div class="mt-5">{{ $orders->onEachSide(1)->links() }}</div>
                        </nav>
                    @endif
                @endif
            @endif
        </div>
    </div>
</x-layouts.public>
