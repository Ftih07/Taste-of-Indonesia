@php
    $isPickup = $order->delivery_option === 'pickup';
    $labels = [
        'waiting' => 'Order Placed',
        'confirmed' => 'Confirmed',
        'assigned' => 'Courier assigned',
        'on_delivery' => 'On Delivery',
        'delivered' => $isPickup ? 'Picked Up' : 'Delivered',
    ];
    $icons = [
        'waiting' => 'fa-clock',
        'confirmed' => 'fa-circle-check',
        'assigned' => 'fa-user-check',
        'on_delivery' => 'fa-motorcycle',
        'delivered' => $isPickup ? 'fa-bag-shopping' : 'fa-house',
    ];
    $steps = array_map(fn (App\Enums\DeliveryStatus $status) => $status->value, $timeline);
    $current = array_search($order->delivery_status, $steps, true);
    $current = $current === false ? -1 : $current;

    // Orders placed before weights were stored on the order fall back to the products' current weights.
    $weightGrams = $order->total_weight_actual !== null
        ? $order->total_weight_actual * 1000
        : $order->items->sum(fn ($item) => ($item->product->weight ?? 0) * $item->quantity);
    $volume = $order->total_volume ?? $order->items->sum(fn ($item) => ($item->product->volume ?? 0) * $item->quantity);

    $rows = [
        'Subtotal' => $order->subtotal,
        'Shipping Cost' => $order->shipping_cost,
        'Delivery Fee' => $order->delivery_fee,
        'Service Fee' => $order->order_fee,
        'Card processing fee' => $order->gross_price - $order->total_price,
    ];
    $callStore = $order->business?->phoneLink();
@endphp

<x-layouts.public :title="'Order #'.$order->order_number">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-sans text-xl font-bold">Order #{{ $order->order_number }}</h1>
                <p class="text-ink-soft">Track your delicious Indonesian food order</p>
            </div>
            <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-400 px-4 py-2 text-ink-soft hover:bg-gray-50">
                <i class="fa-solid fa-arrow-left"></i>Back to Orders
            </a>
        </header>

        {{-- Status timeline --}}
        <section class="mt-8 rounded-xl bg-gradient-to-r from-[#ff6b35] to-[#f7931e] p-6 text-white shadow-md">
            <h2 class="font-sans font-bold"><i class="fa-solid fa-truck-fast mr-2"></i>Delivery Status</h2>

            @if ($order->delivery_status === 'canceled')
                <div class="py-6 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-white text-2xl text-red-500"><i class="fa-solid fa-xmark"></i></span>
                    <p class="mt-3 text-lg font-bold">Order Canceled</p>
                    <p class="text-white/85">This order has been canceled. Your card authorisation has been released.</p>
                </div>
            @else
                <ol class="relative mt-6 grid gap-2" style="grid-template-columns: repeat({{ count($steps) }}, minmax(0, 1fr));">
                    @foreach ($steps as $index => $status)
                        <li class="relative text-center">
                            @unless ($loop->last)
                                <span @class(['absolute left-1/2 top-6 hidden h-0.5 w-full sm:block', 'bg-white' => $index < $current, 'bg-white/40' => $index >= $current]) aria-hidden="true"></span>
                            @endunless
                            <span @class([
                                'relative mx-auto grid h-12 w-12 place-items-center rounded-full',
                                'bg-white text-amber-500' => $index <= $current,
                                'bg-white/40 text-ink/60' => $index > $current,
                            ])><i class="fa-solid {{ $icons[$status] }}"></i></span>
                            <p @class(['mt-2 text-xs font-bold sm:text-base', 'text-white/50' => $index > $current])>{{ $labels[$status] }}</p>
                            @if ($index === $current)
                                <span class="mt-1 inline-block rounded bg-amber-400 px-2 py-0.5 text-xs font-bold text-ink">Current</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            {{-- Summary --}}
            <section class="rounded-xl bg-white shadow-sm ring-1 ring-gray-100 lg:col-span-2">
                <h2 class="border-b border-gray-100 px-4 py-4 font-sans font-bold"><i class="fa-solid fa-receipt mr-2 text-amber-500"></i>Order Summary</h2>
                <div class="grid gap-4 p-4 md:grid-cols-2">
                    <div class="rounded-xl bg-gray-50 p-4">
                        <h3 class="font-sans font-bold"><i class="fa-solid fa-calculator mr-2 text-amber-500"></i>Price Breakdown</h3>
                        <dl class="mt-3 space-y-2">
                            @foreach ($rows as $label => $amount)
                                <div class="flex justify-between"><dt class="text-ink-soft">{{ $label }}:</dt><dd class="font-semibold">A${{ number_format($amount, 2) }}</dd></div>
                            @endforeach
                        </dl>
                        <div class="mt-3 flex justify-between border-t border-gray-300 pt-3 font-bold">
                            <span>Total:</span><span class="text-xl text-amber-500">A${{ number_format($order->gross_price, 2) }}</span>
                        </div>
                        @if ($order->invoice_url)
                            <a href="{{ $order->invoice_url }}" target="_blank" rel="noopener" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-amber-400 px-4 py-2 text-sm font-semibold text-amber-600 hover:bg-amber-50">
                                <i class="fa-solid fa-file-invoice"></i>View Invoice
                            </a>
                        @endif
                    </div>

                    <div class="space-y-4 rounded-xl bg-gray-50 p-4">
                        <h3 class="font-sans font-bold"><i class="fa-solid fa-circle-info mr-2 text-amber-500"></i>Order Details</h3>
                        <div>
                            <p class="text-xs text-ink-muted">Delivery Option</p>
                            <span class="mt-1 inline-flex items-center gap-1.5 rounded bg-amber-400 px-3 py-1 text-sm font-bold">
                                <i class="fa-solid {{ $isPickup ? 'fa-store' : 'fa-truck' }}"></i>{{ ucfirst($order->delivery_option) }}
                            </span>
                        </div>
                        <div>
                            <p class="text-xs text-ink-muted">Order Date</p>
                            <p class="font-bold"><i class="fa-regular fa-calendar mr-2"></i>{{ $order->created_at->format('d M Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-ink-muted">Store</p>
                            <p class="font-bold"><i class="fa-solid fa-store mr-2"></i>{{ $order->business->name ?? '-' }}</p>
                        </div>
                        @if ($isPickup)
                            @php $pickup = $order->pickupBusiness ?? $order->business; @endphp
                            <div>
                                <p class="text-xs text-ink-muted">Pickup Location</p>
                                <p><i class="fa-solid fa-location-dot mr-2"></i>{{ $pickup?->name }}{{ $pickup?->address ? ' — '.$pickup->address : '' }}</p>
                            </div>
                        @else
                            <div>
                                <p class="text-xs text-ink-muted">Shipping Address</p>
                                <p><i class="fa-solid fa-location-dot mr-2"></i>{{ $order->shipping_address ?? 'Not specified' }}</p>
                            </div>
                        @endif
                        @if ($order->partner && ! $isPickup)
                            <div>
                                <p class="text-xs text-ink-muted">Courier</p>
                                <p class="font-bold"><i class="fa-solid fa-motorcycle mr-2"></i>{{ $order->partner->name }}</p>
                            </div>
                        @endif
                        @if ($order->delivery_note)
                            <div>
                                <p class="text-xs text-ink-muted">Delivery Note</p>
                                <p><i class="fa-regular fa-note-sticky mr-2"></i>{{ $order->delivery_note }}</p>
                            </div>
                        @endif
                        <div>
                            <p class="text-xs text-ink-muted">Order Weight &amp; Volume</p>
                            <dl class="mt-1 space-y-1 rounded-lg bg-white p-3 shadow-sm">
                                <div class="flex justify-between"><dt><i class="fa-solid fa-weight-hanging mr-2"></i>Total Weight:</dt><dd class="font-bold">{{ $weightGrams > 0 ? number_format($weightGrams, 2).' gr' : '-' }}</dd></div>
                                <div class="flex justify-between"><dt><i class="fa-solid fa-cube mr-2"></i>Total Volume:</dt><dd class="font-bold">{{ $volume > 0 ? number_format($volume, 0).' cm³' : '-' }}</dd></div>
                            </dl>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Help --}}
            <section class="flex flex-col rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                <h2 class="border-b border-gray-100 px-4 py-4 font-sans font-bold"><i class="fa-solid fa-headset mr-2 text-amber-500"></i>Need Help?</h2>
                <div class="flex flex-1 flex-col p-4 text-center">
                    <i class="fa-solid fa-phone mt-2 self-center text-5xl text-amber-400"></i>
                    <p class="mt-4 text-lg">Contact Support</p>
                    <p class="text-sm text-ink-soft">Have questions about your order?</p>
                    <div class="mt-auto space-y-2 pt-8">
                        @if ($callStore)
                            <a href="{{ $callStore }}" @if (str_starts_with($callStore, 'http')) target="_blank" rel="noopener" @endif class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#ff6b35] px-4 py-2 text-white hover:brightness-105">
                                <i class="fa-solid fa-phone"></i>Call the Store
                            </a>
                        @endif
                        <a href="{{ route('chat.customer') }}" class="flex w-full items-center justify-center gap-2 rounded-lg border border-amber-400 px-4 py-2 text-amber-600 hover:bg-amber-50">
                            <i class="fa-solid fa-comments"></i>Live Chat
                        </a>
                    </div>
                </div>
            </section>
        </div>

        {{-- Items --}}
        <section class="mt-8 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
            <h2 class="border-b border-gray-100 px-4 py-4 font-sans font-bold"><i class="fa-solid fa-utensils mr-2 text-amber-500"></i>Order Items</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4">Product</th>
                            <th class="px-4 py-4">Options</th>
                            <th class="px-4 py-4">Note</th>
                            <th class="px-4 py-4">Qty</th>
                            <th class="px-4 py-4 text-right">Unit Price</th>
                            <th class="px-6 py-4 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($order->items as $item)
                            @php
                                $unitWeight = $item->product->weight ?? 0;
                                $unitVolume = $item->product->volume ?? 0;
                            @endphp
                            <tr class="align-top">
                                <td class="px-6 py-4">
                                    <div class="flex gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-amber-50 text-amber-500"><i class="fa-solid fa-bowl-food"></i></span>
                                        <div>
                                            <p class="font-bold">{{ $item->product->name ?? 'Product not found' }}</p>
                                            <p class="text-xs text-ink-muted">
                                                <i class="fa-solid fa-weight-hanging mr-1"></i>{{ $unitWeight > 0 ? number_format($unitWeight, 2).' gr' : '-' }} per unit
                                                &nbsp;|&nbsp;<i class="fa-solid fa-cube mr-1"></i>{{ $unitVolume > 0 ? number_format($unitVolume, 0).' cm³' : '-' }} per unit
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-sm">
                                    @forelse ($item->options_for_view as $group)
                                        <p><span class="font-semibold">{{ $group['group_name'] }}:</span> {{ collect($group['items'])->pluck('name')->implode(', ') }}</p>
                                    @empty
                                        <span class="text-ink-muted">No options</span>
                                    @endforelse
                                </td>
                                <td class="px-4 py-4 text-sm text-ink-soft">{{ $item->note ?: '-' }}</td>
                                <td class="px-4 py-4"><span class="rounded bg-gray-100 px-3 py-1 text-sm font-bold">{{ $item->quantity }}</span></td>
                                <td class="px-4 py-4 text-right font-bold">A${{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-6 py-4 text-right font-bold text-amber-500">A${{ number_format($item->total_price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.public>
