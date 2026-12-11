@use('App\Enums\DeliveryStatus')
@use('App\Enums\PaymentStatus')
<x-layouts.dashboard :title="'Order #'.$order->order_number">
    @php
        $pickup = $order->delivery_option === 'pickup';
        $isNew = $order->delivery_status === DeliveryStatus::Waiting && $order->payment?->status === PaymentStatus::Pending;
        $isCourier = \App\Support\OrderStatusFlow::isCourierOrder($order);
        $current = array_search($order->delivery_status, $timeline, true);
        $canceled = $order->delivery_status === DeliveryStatus::Canceled;
        $payout = $order->sellerPayout();
        $pickupPlace = $order->pickupBusiness ?? $business;
        $placed = $order->created_at->timezone(config('marketplace.timezone'));
    @endphp

    <x-dashboard.header :title="'Order #'.$order->order_number" :back="route('dashboard.orders')"
                        :subtitle="'Placed '.$placed->format('l j F Y, H:i').' · '.($pickup ? 'Pickup' : 'Delivery')">
        <x-slot:actions>
            <x-order-status :status="$order->delivery_status" :pickup="$pickup" class="px-3 py-1 text-sm" />
        </x-slot:actions>
    </x-dashboard.header>

    @include('dashboard.orders.partials.errors')

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <div class="space-y-6">
            {{-- Items --}}
            <section class="card p-6">
                <h2 class="text-xl font-bold">{{ $order->items->sum('quantity') }} {{ Str::plural('item', $order->items->sum('quantity')) }}</h2>
                <ul class="mt-4 divide-y divide-ink/5">
                    @foreach ($order->items as $item)
                        <li class="flex gap-4 py-4">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-50 font-semibold text-brand-700">{{ $item->quantity }}×</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $item->product->name ?? 'Deleted product' }}</p>
                                @foreach ($item->options_for_view as $group)
                                    <p class="text-sm text-ink-muted">
                                        {{ $group['group_name'] ?? 'Options' }}:
                                        {{ collect($group['items'])->map(fn ($opt) => ($opt['name'] ?? 'Option').(($opt['price'] ?? 0) > 0 ? ' (+A$'.number_format($opt['price'], 2).')' : ''))->join(', ') }}
                                    </p>
                                @endforeach
                                @if ($item->note)
                                    <p class="mt-2 rounded-lg bg-saffron/15 px-3 py-2 text-sm"><i class="fa-solid fa-note-sticky mr-1 text-amber-600"></i>{{ $item->note }}</p>
                                @endif
                                @if ($item->unavailable_preference)
                                    <p class="mt-2 text-sm text-ink-muted"><span class="font-medium text-ink-soft">If unavailable:</span> {{ $item->unavailable_preference }}</p>
                                @endif
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-semibold">A${{ number_format($item->total_price, 2) }}</p>
                                <p class="text-xs text-ink-muted">A${{ number_format($item->unit_price, 2) }} each</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- Customer --}}
                <section class="card p-6">
                    <h2 class="text-xl font-bold">Customer</h2>
                    <div class="mt-4 flex items-center gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink font-semibold text-white">{{ mb_strtoupper(mb_substr($order->user->name ?? '?', 0, 1)) }}</span>
                        <p class="min-w-0 truncate font-semibold">{{ $order->user->name ?? 'Unknown customer' }}</p>
                    </div>
                    <ul class="mt-4 space-y-2 text-sm">
                        @if ($order->user?->contact)
                            <li><i class="fa-solid fa-phone mr-2 w-4 text-ink-muted"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $order->user->contact) }}" class="hover:underline">{{ $order->user->contact }}</a></li>
                        @endif
                        @if ($order->user?->email)
                            <li class="truncate"><i class="fa-regular fa-envelope mr-2 w-4 text-ink-muted"></i><a href="mailto:{{ $order->user->email }}" class="hover:underline">{{ $order->user->email }}</a></li>
                        @endif
                        <li><i class="fa-regular fa-comments mr-2 w-4 text-ink-muted"></i><a href="{{ route('chat.seller') }}" class="font-medium text-brand-600 hover:underline">Open messages</a></li>
                    </ul>
                </section>

                {{-- Pickup or delivery --}}
                <section class="card p-6">
                    <h2 class="text-xl font-bold">{{ $pickup ? 'Pickup' : 'Delivery' }}</h2>
                    @if ($pickup)
                        <p class="mt-4 text-sm text-ink-muted">The customer collects the order from</p>
                        <p class="font-semibold">{{ $pickupPlace->name }}</p>
                        <p class="text-sm text-ink-soft">{{ $pickupPlace->address }}</p>
                    @else
                        <p class="mt-4 text-sm text-ink-soft">{{ $order->shipping_address ?: 'No address given' }}</p>
                        @if ($order->shipping_address || ($order->shipping_lat && $order->shipping_lng))
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $order->shipping_lat && $order->shipping_lng ? $order->shipping_lat.','.$order->shipping_lng : urlencode($order->shipping_address) }}"
                               target="_blank" rel="noopener" class="btn-secondary mt-3 !px-4 !py-1.5 text-xs"><i class="fa-solid fa-map-location-dot"></i>Open in Google Maps</a>
                        @endif
                        @if ($order->fulfilled_by)
                            <p class="mt-4 text-sm"><span class="text-ink-muted">Delivered by</span> <span class="font-medium">{{ $isCourier ? ($order->partner->name ?? 'a Taste of Indonesia courier') : 'you' }}</span></p>
                        @endif
                    @endif
                    @if ($order->delivery_note)
                        <p class="mt-4 rounded-lg bg-saffron/15 px-3 py-2 text-sm"><i class="fa-solid fa-note-sticky mr-1 text-amber-600"></i>{{ $order->delivery_note }}</p>
                    @endif
                    @if ((float) $order->total_weight_actual > 0)
                        <p class="mt-4 text-xs text-ink-muted">
                            Weight {{ rtrim(rtrim(number_format($order->total_weight_actual, 2), '0'), '.') }} kg
                            @if ($order->chargeable_weight) · charged as {{ rtrim(rtrim(number_format($order->chargeable_weight, 2), '0'), '.') }} kg @endif
                        </p>
                    @endif
                </section>
            </div>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-8">
            {{-- What to do next --}}
            <section @class(['card p-6', 'ring-2 ring-brand-500' => $isNew])>
                @if ($isNew)
                    <h2 class="text-xl font-bold">Accept this order?</h2>
                    <p class="mt-2 text-sm text-ink-muted">The customer's card is authorised. Accepting charges it and tells the customer you're preparing the order.</p>
                    @if ($deadline = $order->acceptDeadline())
                        <p class="mt-3 rounded-lg bg-saffron/15 px-3 py-2 text-sm">
                            <i class="fa-regular fa-clock mr-1 text-amber-600"></i>Accept by <strong>{{ $deadline->timezone(config('marketplace.timezone'))->format('D j M, H:i') }}</strong>, or the order is cancelled automatically.
                        </p>
                    @endif
                    <form method="POST" action="{{ route('dashboard.orders.approve', $order->id) }}" class="mt-5 space-y-2">
                        @csrf
                        @method('PATCH')
                        @if ($pickup)
                            <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-check"></i>Accept order</button>
                        @elseif ($business->partner)
                            <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-check"></i>Accept order</button>
                            <p class="pt-1 text-xs text-ink-muted"><i class="fa-solid fa-truck-fast mr-1"></i>{{ $business->partner->name }}, your delivery partner, picks it up and delivers it.</p>
                        @else
                            <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-check"></i>Accept, I'll deliver it</button>
                        @endif
                    </form>
                    <form method="POST" action="{{ route('dashboard.orders.reject', $order->id) }}" class="mt-2"
                          x-data x-on:submit="if (! confirm('Reject this order? The customer is not charged and gets a notification.')) $event.preventDefault()">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-ghost w-full text-red-600 hover:bg-red-50 hover:text-red-700">Reject order</button>
                    </form>
                @elseif ($isCourier && in_array($order->delivery_status, [DeliveryStatus::Confirmed, DeliveryStatus::Assigned, DeliveryStatus::OnDelivery], true))
                    <h2 class="text-xl font-bold">Courier delivery</h2>
                    <p class="mt-2 text-sm text-ink-muted">
                        @if ($order->partner)
                            <span class="font-semibold text-ink">{{ $order->partner->name }}</span> collects this order and updates the delivery status. Have it packed and ready.
                        @else
                            The Taste of Indonesia team is choosing a delivery partner. Have the order packed and ready.
                        @endif
                    </p>
                @elseif ($nextStatuses)
                    <h2 class="text-xl font-bold">Next step</h2>
                    <form method="POST" action="{{ route('dashboard.orders.updateStatus', $order->id) }}" class="mt-4 space-y-2">
                        @csrf
                        @method('PATCH')
                        @foreach ($nextStatuses as $status)
                            <button type="submit" name="delivery_status" value="{{ $status->value }}" @class(['w-full', 'btn-primary' => $loop->first, 'btn-secondary' => ! $loop->first])>
                                @if ($status === DeliveryStatus::OnDelivery)
                                    <i class="fa-solid fa-truck"></i>Out for delivery
                                @else
                                    <i class="fa-solid fa-check"></i>{{ $pickup ? 'Customer collected it' : 'Delivered' }}
                                @endif
                            </button>
                        @endforeach
                    </form>
                    <p class="mt-3 text-xs text-ink-muted">The customer gets a notification and a chat message for each update.</p>
                @elseif ($order->delivery_status === DeliveryStatus::Delivered)
                    <h2 class="text-xl font-bold">Completed</h2>
                    <p class="mt-2 text-sm text-ink-muted">{{ $pickup ? 'The customer collected this order.' : 'This order was delivered.' }}</p>
                @elseif ($canceled)
                    <h2 class="text-xl font-bold">Canceled</h2>
                    <p class="mt-2 text-sm text-ink-muted">This order was canceled and the customer was not charged.</p>
                @else
                    <h2 class="text-xl font-bold">Waiting for payment</h2>
                    <p class="mt-2 text-sm text-ink-muted">You can accept the order once the customer's payment is confirmed.</p>
                @endif
            </section>

            {{-- Progress --}}
            @unless ($canceled)
                <section class="card p-6">
                    <h2 class="text-lg font-bold">Progress</h2>
                    <ol class="mt-4 space-y-0">
                        @foreach ($timeline as $i => $step)
                            @php
                                $done = $current !== false && $i <= $current;
                                $label = match ($step) {
                                    DeliveryStatus::Waiting => 'Order placed',
                                    DeliveryStatus::Confirmed => 'Accepted',
                                    DeliveryStatus::Assigned => 'Courier assigned',
                                    DeliveryStatus::OnDelivery => 'Out for delivery',
                                    DeliveryStatus::Delivered => $pickup ? 'Collected' : 'Delivered',
                                    default => $step->label(),
                                };
                            @endphp
                            <li class="relative flex gap-3 pb-5 last:pb-0">
                                @unless ($loop->last)
                                    <span @class(['absolute left-[11px] top-6 h-[calc(100%-1rem)] w-0.5', 'bg-emerald-500' => $current !== false && $i < $current, 'bg-ink/10' => ! ($current !== false && $i < $current)])></span>
                                @endunless
                                <span @class(['relative grid h-6 w-6 shrink-0 place-items-center rounded-full text-[11px]', 'bg-emerald-500 text-white' => $done, 'bg-sand text-ink-muted ring-1 ring-ink/10' => ! $done])>
                                    @if ($done)<i class="fa-solid fa-check"></i>@else{{ $i + 1 }}@endif
                                </span>
                                <span @class(['text-sm', 'font-semibold' => $i === $current, 'text-ink-muted' => ! $done])>{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endunless

            {{-- Money --}}
            <section class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold">Payment</h2>
                    @if ($order->invoice_url)
                        <a href="{{ $order->invoice_url }}" target="_blank" rel="noopener" class="text-sm font-semibold text-brand-600 hover:underline"><i class="fa-solid fa-file-invoice mr-1"></i>Invoice</a>
                    @endif
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    @foreach (array_filter([
                        'Items' => $order->subtotal,
                        'Voucher '.$order->voucher_code.' (from your payout)' => $order->discount > 0 ? -$order->discount : null,
                        'Delivery fee' => $order->delivery_fee > 0 ? $order->delivery_fee : null,
                        'Shipping by weight' => $order->shipping_cost > 0 ? $order->shipping_cost : null,
                        'Tax' => $order->tax > 0 ? $order->tax : null,
                        'Service fee (Taste of Indonesia)' => $order->order_fee > 0 ? $order->order_fee : null,
                    ], fn ($value) => $value !== null) as $label => $value)
                        <div class="flex justify-between gap-4"><dt class="text-ink-muted">{{ $label }}</dt><dd>{{ $value < 0 ? '−' : '' }}A${{ number_format(abs($value), 2) }}</dd></div>
                    @endforeach
                    <div class="flex justify-between gap-4 border-t border-ink/5 pt-2"><dt class="text-ink-muted">Order total</dt><dd>A${{ number_format($order->total_price, 2) }}</dd></div>
                    @foreach ($order->refunds as $refund)
                        <div class="flex justify-between gap-4 text-red-600"><dt>Refunded {{ $refund->created_at->timezone(config('marketplace.timezone'))->format('d M') }}@if ($refund->reason) · {{ $refund->reason }}@endif</dt><dd>−A${{ number_format((float) $refund->amount, 2) }}</dd></div>
                    @endforeach
                    <div class="flex items-baseline justify-between gap-4 pt-1">
                        <dt class="font-semibold">Your payout</dt>
                        <dd class="font-display text-2xl font-bold text-brand-600">A${{ number_format($payout, 2) }}</dd>
                    </div>
                </dl>
                @if ($order->gross_price > $order->total_price)
                    <p class="mt-3 text-xs text-ink-muted">The customer's card was charged A${{ number_format($order->gross_price, 2) }}, including card fees.</p>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.dashboard>
