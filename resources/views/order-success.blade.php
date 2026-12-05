@php
    $rows = [
        'Subtotal' => $order->subtotal,
        'Delivery fee' => $order->delivery_fee,
        'Shipping (by weight)' => $order->shipping_cost,
        'Service fee' => $order->order_fee,
        'Card processing fee' => $order->gross_price - $order->total_price,
    ];
@endphp

<x-layouts.public title="Order placed">
    <section class="mx-auto max-w-2xl px-4 py-16">
        <div class="text-center">
            <div class="success-check mx-auto" aria-hidden="true"><i class="fa-solid fa-check"></i></div>
            <h1 class="mt-6 text-4xl font-bold">Order placed!</h1>
            <p class="mt-3 text-ink-muted">
                Thank you! {{ $order->business->name }} has received order
                <span class="font-semibold text-ink">#{{ $order->order_number }}</span>.
            </p>
        </div>

        <ol class="card mt-10 grid gap-4 p-6 text-sm sm:grid-cols-3">
            @foreach ([
                ['fa-credit-card', 'Card authorised', 'Nothing is charged yet.', true],
                ['fa-store', 'Store accepts', 'Then your card is charged.', false],
                [$order->delivery_option === 'pickup' ? 'fa-bag-shopping' : 'fa-motorcycle', $order->delivery_option === 'pickup' ? 'Ready to collect' : 'On its way', 'We notify you at each step.', false],
            ] as [$icon, $title, $text, $done])
                <li class="flex gap-3 sm:flex-col sm:items-center sm:text-center">
                    <span @class(['grid h-10 w-10 shrink-0 place-items-center rounded-full', 'bg-emerald-100 text-emerald-700' => $done, 'bg-sand text-ink-muted' => ! $done])>
                        <i class="fa-solid {{ $icon }}"></i>
                    </span>
                    <span>
                        <span class="block font-semibold">{{ $title }}</span>
                        <span class="block text-ink-muted">{{ $text }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
        @if ($deadline = $order->acceptDeadline())
            <p class="mt-4 text-center text-sm text-ink-muted">
                <i class="fa-regular fa-clock mr-1"></i>If the store hasn't accepted by {{ $deadline->timezone(config('marketplace.timezone'))->format('D j M, H:i') }}, the order is cancelled and your card is not charged.
            </p>
        @endif

        <div class="card mt-6 p-6">
            <h2 class="text-xl font-bold">Order summary</h2>
            <ul class="mt-4 divide-y divide-ink/5">
                @foreach ($order->items as $item)
                    <li class="flex gap-3 py-3">
                        <span class="badge h-fit bg-sand text-ink">{{ $item->quantity }}×</span>
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-medium">{{ $item->product->name }}</p>
                            @foreach ($item->options_for_view as $group)
                                <p class="text-xs text-ink-muted">
                                    {{ $group['group_name'] }}:
                                    {{ collect($group['items'])->map(fn ($option) => $option['name'].(($option['price'] ?? 0) > 0 ? ' (+A$'.number_format($option['price'], 2).')' : ''))->implode(', ') }}
                                </p>
                            @endforeach
                        </div>
                        <span class="text-sm font-semibold">A${{ number_format($item->total_price, 2) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="space-y-2 border-t border-ink/5 pt-4 text-sm">
                @foreach ($rows as $label => $amount)
                    <div class="flex justify-between"><dt class="text-ink-muted">{{ $label }}</dt><dd>A${{ number_format($amount, 2) }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-4 flex items-baseline justify-between border-t border-ink/5 pt-4">
                <span class="font-semibold">Total authorised</span>
                <span class="font-display text-2xl font-bold">A${{ number_format($order->gross_price, 2) }}</span>
            </div>
        </div>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('orders.tracking', $order) }}" class="btn-primary"><i class="fa-solid fa-location-dot"></i>Track this order</a>
            @if ($order->invoice_url)
                <a href="{{ $order->invoice_url }}" target="_blank" rel="noopener" class="btn-secondary"><i class="fa-solid fa-file-invoice"></i>Download invoice</a>
            @endif
            <a href="{{ route('orders.index') }}" class="btn-ghost">All my orders</a>
        </div>
    </section>
</x-layouts.public>
