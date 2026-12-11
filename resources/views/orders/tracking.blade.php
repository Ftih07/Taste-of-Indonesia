@use('App\Enums\DeliveryStatus')
@php
    $isPickup = $order->delivery_option === 'pickup';
    $labels = [
        'waiting' => 'Order placed',
        'confirmed' => 'Accepted',
        'assigned' => 'Courier assigned',
        'on_delivery' => 'On the way',
        'delivered' => $isPickup ? 'Picked up' : 'Delivered',
    ];
    $icons = [
        'waiting' => 'fa-receipt',
        'confirmed' => 'fa-store',
        'assigned' => 'fa-user-check',
        'on_delivery' => 'fa-motorcycle',
        'delivered' => $isPickup ? 'fa-bag-shopping' : 'fa-house',
    ];
    $steps = array_map(fn (DeliveryStatus $status) => $status->value, $timeline);
    $current = array_search($order->delivery_status?->value, $steps, true);
    $current = $current === false ? -1 : $current;

    // Orders placed before weights were stored on the order fall back to the products' current weights.
    $weightGrams = $order->total_weight_actual !== null
        ? $order->total_weight_actual * 1000
        : $order->items->sum(fn ($item) => ($item->product->weight ?? 0) * $item->quantity);
    $volume = $order->total_volume ?? $order->items->sum(fn ($item) => ($item->product->volume ?? 0) * $item->quantity);

    $rows = [
        'Subtotal' => $order->subtotal,
        'Delivery fee' => $order->delivery_fee,
        'Shipping (by weight)' => $order->shipping_cost,
        'Service fee' => $order->order_fee,
        'Card processing fee' => $order->gross_price - $order->total_price,
    ];
    $callStore = $order->business?->phoneLink();
    $pickup = $order->pickupBusiness ?? $order->business;
@endphp

<x-layouts.public :title="'Order #'.$order->order_number">
    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <a href="{{ route('orders.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink"><i class="fa-solid fa-arrow-left mr-1"></i>My orders</a>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <h1 class="text-4xl font-bold">Order #{{ $order->order_number }}</h1>
            <x-order-status :status="$order->delivery_status" :pickup="$isPickup" class="text-sm" />
        </div>
        <p class="mt-2 text-ink-muted">{{ $order->business->name ?? 'Store' }} · placed {{ $order->created_at->timezone(config('marketplace.timezone'))->format('d M Y, H:i') }}</p>

        {{-- Progress --}}
        <div class="card mt-8 p-6">
            @if ($order->delivery_status === DeliveryStatus::Canceled)
                <div class="flex items-center gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-red-100 text-xl text-red-600"><i class="fa-solid fa-xmark"></i></span>
                    <div>
                        <p class="font-semibold">This order was canceled</p>
                        <p class="text-sm text-ink-muted">
                            @if ($order->isFullyRefunded())
                                Your payment of A${{ number_format((float) $order->gross_price, 2) }} was refunded to your card. Banks usually show it within 5–10 business days.
                            @elseif ($order->payment?->status === App\Enums\PaymentStatus::Paid)
                                Your card was charged for this order and we're refunding it; we'll email you once it's sent.
                            @else
                                Your card authorisation has been released, so you won't be charged.
                            @endif
                        </p>
                    </div>
                </div>
            @else
                <ol class="grid gap-y-4" style="grid-template-columns: repeat({{ count($steps) }}, minmax(0, 1fr));" aria-label="Order progress">
                    @foreach ($steps as $index => $status)
                        <li class="relative flex flex-col items-center text-center" @if ($index === $current) aria-current="step" @endif>
                            @unless ($loop->last)
                                <span @class(['absolute left-1/2 top-5 h-0.5 w-full', 'bg-brand-500' => $index < $current, 'bg-ink/10' => $index >= $current]) aria-hidden="true"></span>
                            @endunless
                            <span @class([
                                'relative grid h-10 w-10 place-items-center rounded-full text-sm',
                                'bg-brand-500 text-white' => $index <= $current,
                                'ring-4 ring-brand-100' => $index === $current,
                                'bg-sand text-ink-muted' => $index > $current,
                            ])><i class="fa-solid {{ $icons[$status] }}"></i></span>
                            <span @class(['mt-2 text-xs font-medium sm:text-sm', 'text-ink-muted' => $index > $current])>{{ $labels[$status] }}</span>
                        </li>
                    @endforeach
                </ol>
                @if (App\Support\OrderStatusFlow::needsCourier($order))
                    <p class="mt-6 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-900">
                        <i class="fa-solid fa-truck-fast mr-1"></i>
                        {{ $order->business->name ?? 'The store' }} accepted your order. We're choosing a delivery partner to bring it to you.
                    </p>
                @elseif ($order->delivery_status === DeliveryStatus::Assigned && $order->partner)
                    <p class="mt-6 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-900">
                        <i class="fa-solid fa-truck-fast mr-1"></i>
                        <strong>{{ $order->partner->name }}</strong> will pick up your order and deliver it.
                    </p>
                @endif
                @if ($deadline = $order->acceptDeadline())
                    <p class="mt-6 rounded-xl bg-saffron/15 px-4 py-3 text-sm">
                        <i class="fa-regular fa-clock mr-1 text-amber-600"></i>
                        Waiting for {{ $order->business->name ?? 'the store' }} to accept. If they haven't by
                        <strong>{{ $deadline->timezone(config('marketplace.timezone'))->format('D j M, H:i') }}</strong>, the order is cancelled automatically and your card is not charged.
                    </p>
                @endif
            @endif
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <div class="space-y-6">
                {{-- Items --}}
                <div class="card p-6">
                    <h2 class="text-xl font-bold">Items</h2>
                    <ul class="mt-4 divide-y divide-ink/5">
                        @foreach ($order->items as $item)
                            <li class="flex gap-3 py-3">
                                <span class="badge h-fit bg-sand text-ink">{{ $item->quantity }}×</span>
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="font-medium">{{ $item->product->name ?? 'Product not found' }}</p>
                                    @foreach ($item->options_for_view as $group)
                                        <p class="text-xs text-ink-muted">{{ $group['group_name'] }}: {{ collect($group['items'])->pluck('name')->implode(', ') }}</p>
                                    @endforeach
                                    @if ($item->note)
                                        <p class="text-xs italic text-ink-muted">“{{ $item->note }}”</p>
                                    @endif
                                    <p class="text-xs text-ink-muted">A${{ number_format($item->unit_price, 2) }} each</p>
                                </div>
                                <span class="text-sm font-semibold">A${{ number_format($item->total_price, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Details --}}
                <div class="card p-6">
                    <h2 class="text-xl font-bold">{{ $isPickup ? 'Pickup' : 'Delivery' }} details</h2>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        @if ($isPickup)
                            <div>
                                <dt class="text-ink-muted">Pick up at</dt>
                                <dd class="mt-0.5 font-medium">{{ $pickup?->name }}</dd>
                                <dd class="text-ink-soft">{{ $pickup?->address }}</dd>
                            </div>
                        @else
                            <div>
                                <dt class="text-ink-muted">Deliver to</dt>
                                <dd class="mt-0.5 font-medium">{{ $order->shipping_address ?? 'Not specified' }}</dd>
                            </div>
                            @if ($order->partner)
                                <div>
                                    <dt class="text-ink-muted">Courier</dt>
                                    <dd class="mt-0.5 font-medium">{{ $order->partner->name }}</dd>
                                </div>
                            @endif
                        @endif
                        @if ($order->delivery_note)
                            <div class="sm:col-span-2">
                                <dt class="text-ink-muted">Your note</dt>
                                <dd class="mt-0.5 whitespace-pre-line">{{ $order->delivery_note }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-ink-muted">Parcel</dt>
                            <dd class="mt-0.5">{{ $weightGrams > 0 ? number_format($weightGrams).' g' : '—' }} · {{ $volume > 0 ? number_format($volume).' cm³' : '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <aside class="space-y-6 lg:sticky lg:top-24">
                <div class="card p-6">
                    <h2 class="text-xl font-bold">Payment</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        @foreach ($rows as $label => $amount)
                            <div class="flex justify-between"><dt class="text-ink-muted">{{ $label }}</dt><dd>A${{ number_format($amount, 2) }}</dd></div>
                        @endforeach
                    </dl>
                    <div class="mt-4 flex items-baseline justify-between border-t border-ink/5 pt-4">
                        <span class="font-semibold">Total</span>
                        <span class="font-display text-2xl font-bold">A${{ number_format($order->gross_price, 2) }}</span>
                    </div>
                    @foreach ($order->refunds as $refund)
                        <div class="mt-2 flex justify-between text-sm text-emerald-700">
                            <span>Refunded {{ $refund->created_at->timezone(config('marketplace.timezone'))->format('d M') }}</span>
                            <span>−A${{ number_format((float) $refund->amount, 2) }}</span>
                        </div>
                    @endforeach
                    @if ($order->invoice_url)
                        <a href="{{ $order->invoice_url }}" target="_blank" rel="noopener" class="btn-secondary mt-4 w-full"><i class="fa-solid fa-file-invoice"></i>Invoice (PDF)</a>
                    @endif
                </div>

                <div class="card p-6">
                    <h2 class="text-xl font-bold">Need help?</h2>
                    <p class="mt-1 text-sm text-ink-muted">Questions about this order? Get in touch with the store.</p>
                    <div class="mt-4 space-y-2">
                        <a href="{{ route('chat.customer') }}" class="btn-primary w-full"><i class="fa-regular fa-comments"></i>Message the store</a>
                        @if ($callStore)
                            <a href="{{ $callStore }}" @if (str_starts_with($callStore, 'http')) target="_blank" rel="noopener" @endif class="btn-secondary w-full">
                                <i class="fa-solid fa-phone"></i>Call the store
                            </a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.public>
