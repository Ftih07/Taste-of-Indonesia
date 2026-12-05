@use('App\Enums\DeliveryStatus')
@php
    $statCards = [
        ['Waiting for store', $stats['pending'], 'fa-hourglass-half', 'waiting'],
        ['Being prepared', $stats['processing'], 'fa-fire-burner', 'confirmed'],
        ['On the way', $stats['on_delivery'], 'fa-motorcycle', 'on_delivery'],
        ['Delivered', $stats['delivered'], 'fa-circle-check', 'delivered'],
    ];
    $filtersOpen = request()->hasAny(['date_from', 'date_to', 'product', 'delivery_option', 'payment_status', 'order_number']);
@endphp

<x-layouts.public title="My orders">
    <section class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="text-4xl font-bold">My orders</h1>
        <p class="mt-2 text-ink-muted">Track your orders and review the ones you've received.</p>

        @if (! $hasOrders)
            <div class="card mt-8 p-12 text-center">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-2xl text-brand-500"><i class="fa-solid fa-bag-shopping"></i></span>
                <h2 class="mt-5 text-xl font-bold">No orders yet</h2>
                <p class="mt-2 text-ink-muted">Find an Indonesian restaurant or grocery near you and place your first order.</p>
                <a href="{{ route('tokorestoran') }}" class="btn-primary mt-6">Explore stores</a>
            </div>
        @else
            {{-- Status overview doubles as a quick filter --}}
            <div class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($statCards as [$label, $count, $icon, $status])
                    <a href="{{ route('orders.index', request('status') === $status ? [] : ['status' => $status]) }}"
                       @class(['card flex items-center gap-3 p-4 transition hover:-translate-y-0.5', 'ring-2 ring-brand-500' => request('status') === $status])>
                        <span class="grid h-10 w-10 place-items-center rounded-full bg-brand-50 text-brand-500"><i class="fa-solid {{ $icon }}"></i></span>
                        <span>
                            <span class="block font-display text-2xl font-bold leading-none">{{ $count }}</span>
                            <span class="text-xs text-ink-muted">{{ $label }}</span>
                        </span>
                    </a>
                @endforeach
            </div>

            <details class="card mt-6 p-5" @if ($filtersOpen) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between font-semibold">
                    <span><i class="fa-solid fa-sliders mr-2 text-brand-500"></i>Filter orders</span>
                    <i class="fa-solid fa-chevron-down text-sm text-ink-muted"></i>
                </summary>
                <form method="GET" action="{{ route('orders.index') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="block text-sm font-medium">Order number
                        <input type="text" name="order_number" value="{{ request('order_number') }}" placeholder="TOI-…" class="input mt-1">
                    </label>
                    <label class="block text-sm font-medium">Product
                        <input type="text" name="product" value="{{ request('product') }}" placeholder="e.g. Rendang" class="input mt-1">
                    </label>
                    <label class="block text-sm font-medium">Status
                        <select name="status" class="input mt-1">
                            <option value="">Any status</option>
                            @foreach (DeliveryStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium">Delivery or pickup
                        <select name="delivery_option" class="input mt-1">
                            <option value="">Both</option>
                            <option value="delivery" @selected(request('delivery_option') === 'delivery')>Delivery</option>
                            <option value="pickup" @selected(request('delivery_option') === 'pickup')>Pickup</option>
                        </select>
                    </label>
                    <label class="block text-sm font-medium">Payment
                        <select name="payment_status" class="input mt-1">
                            <option value="">Any payment</option>
                            <option value="pending" @selected(request('payment_status') === 'pending')>Authorised, awaiting store</option>
                            <option value="paid" @selected(request('payment_status') === 'paid')>Paid</option>
                            <option value="failed" @selected(request('payment_status') === 'failed')>Failed or canceled</option>
                        </select>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block text-sm font-medium">From
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="input mt-1">
                        </label>
                        <label class="block text-sm font-medium">To
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="input mt-1">
                        </label>
                    </div>
                    <div class="flex justify-end gap-3 sm:col-span-2 lg:col-span-3">
                        <a href="{{ route('orders.index') }}" class="btn-ghost">Reset</a>
                        <button type="submit" class="btn-primary">Apply filters</button>
                    </div>
                </form>
            </details>

            @if ($orders->isEmpty())
                <div class="card mt-6 p-12 text-center">
                    <h2 class="text-xl font-bold">No orders match these filters</h2>
                    <p class="mt-2 text-ink-muted">Try different filters or clear them to see all your orders.</p>
                    <a href="{{ route('orders.index') }}" class="btn-secondary mt-6">Clear filters</a>
                </div>
            @else
                <ul class="mt-6 space-y-4">
                    @foreach ($orders as $order)
                        <li class="card p-5" x-data="{ reviewing: @js((int) old('order_id') === $order->id && $errors->any()) }">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold">{{ $order->business->name ?? 'Store' }}</p>
                                    <p class="text-xs text-ink-muted">
                                        #{{ $order->order_number }} · {{ $order->created_at->format('d M Y, H:i') }} · {{ ucfirst($order->delivery_option) }}
                                    </p>
                                </div>
                                <x-order-status :status="$order->delivery_status" :pickup="$order->delivery_option === 'pickup'" />
                            </div>

                            <p class="mt-3 text-sm text-ink-soft">
                                {{ $order->items->map(fn ($item) => $item->quantity.'× '.($item->product->name ?? 'Unknown product'))->implode(', ') }}
                            </p>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ink/5 pt-4">
                                <span class="font-display text-xl font-bold">A${{ number_format($order->gross_price, 2) }}</span>
                                <div class="flex flex-wrap gap-2">
                                    @if ($order->delivery_status === DeliveryStatus::Delivered)
                                        @if ($order->testimonial)
                                            <span class="badge bg-emerald-50 text-emerald-700"><i class="fa-solid fa-circle-check"></i>Reviewed</span>
                                        @else
                                            <button type="button" @click="reviewing = true" class="btn-secondary !py-2"><i class="fa-regular fa-star"></i>Write a review</button>
                                            @include('orders.partials.review-modal', ['order' => $order])
                                        @endif
                                    @endif
                                    <a href="{{ route('orders.tracking', $order) }}" class="btn-primary !py-2">Track order</a>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">{{ $orders->links() }}</div>
            @endif
        @endif
    </section>
</x-layouts.public>
