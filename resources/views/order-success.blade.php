@php
    $status = App\Enums\DeliveryStatus::tryFrom($order->delivery_status);
    $rows = [
        ['fa-calculator', 'Subtotal', $order->subtotal],
        ['fa-box-open', 'Shipping Cost', $order->shipping_cost],
        ['fa-truck-fast', 'Delivery Fee', $order->delivery_fee],
        ['fa-bell-concierge', 'Service Fee', $order->order_fee],
        ['fa-credit-card', 'Card processing fee', $order->gross_price - $order->total_price],
    ];
@endphp

<x-layouts.public title="Order Confirmed">
    <div class="-mb-24 bg-gradient-to-br from-[#fff5e6] to-[#fff8f0] pb-24">
        <div class="mx-auto max-w-3xl px-4 py-12">
            <header class="text-center">
                <div class="success-check mx-auto" aria-hidden="true"><i class="fa-solid fa-check"></i></div>
                <h1 class="mt-6 text-5xl font-bold">Order Confirmed!</h1>
                <p class="mt-3 text-lg text-ink-soft">Thank you! {{ $order->business->name }} has received your order.</p>
                <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-gradient-to-br from-[#ff6b35] to-[#f7931e] px-5 py-2 text-white shadow-[0_4px_15px_rgba(255,107,53,0.3)]">
                    <i class="fa-solid fa-receipt"></i><strong>Order #{{ $order->order_number }}</strong>
                </p>
            </header>

            {{-- Status --}}
            <section class="mt-10 overflow-hidden rounded-[20px] bg-white shadow-xl">
                <div class="flex items-center justify-center gap-4 bg-gradient-to-br from-[#28a745] to-[#20c997] py-5 text-white">
                    <i class="fa-solid fa-clock text-2xl"></i>
                    <div>
                        <h2 class="font-sans font-bold">Order Status</h2>
                        <p class="text-sm opacity-75">Current status of your order</p>
                    </div>
                </div>
                <div class="p-6 text-center">
                    <span class="inline-flex items-center gap-2 rounded-full bg-gradient-to-br from-[#17a2b8] to-[#138496] px-5 py-2 font-bold text-white">
                        <i class="fa-solid fa-circle-info"></i>{{ $status?->label() ?? ucfirst($order->delivery_status) }}
                    </span>
                    <p class="mt-3 text-ink-muted">Your card is authorised. You'll only be charged once the store accepts the order, and we'll keep you updated on its progress.</p>
                </div>
            </section>

            {{-- Summary --}}
            <section class="mt-8 overflow-hidden rounded-[20px] bg-white shadow-xl">
                <div class="bg-gradient-to-br from-[#ff6b35] to-[#f7931e] py-5 text-center text-white">
                    <h2 class="font-sans text-xl font-bold">Order Summary</h2>
                    <p class="text-sm opacity-75">Review your delicious order</p>
                </div>

                <ul class="divide-y divide-[#ffe4d6]">
                    @foreach ($order->items as $item)
                        <li class="flex items-start justify-between gap-4 p-5">
                            <div class="flex min-w-0 gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-[#fff5e6] to-[#ffe4d6] font-bold text-brand-500">{{ $item->quantity }}</span>
                                <div class="min-w-0">
                                    <p class="font-bold">{{ $item->product->name }}</p>
                                    <p class="text-sm text-ink-muted">{{ $item->quantity }} × A${{ number_format($item->unit_price, 2) }}</p>
                                    @foreach ($item->options_for_view as $group)
                                        @foreach ($group['items'] as $option)
                                            <p class="text-xs text-ink-muted">
                                                <i class="fa-solid fa-plus mr-1 text-[0.6rem] text-brand-500"></i>{{ $option['name'] }}
                                                @if (($option['price'] ?? 0) > 0)
                                                    <span class="font-bold">(+A${{ number_format($option['price'], 2) }})</span>
                                                @endif
                                            </p>
                                        @endforeach
                                    @endforeach
                                </div>
                            </div>
                            <span class="text-lg font-bold text-brand-500">A${{ number_format($item->total_price, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                <dl class="space-y-2 bg-gradient-to-br from-[#fff8f5] to-[#fff5e6] px-5 py-4 text-sm">
                    @foreach ($rows as [$icon, $label, $amount])
                        <div class="flex justify-between">
                            <dt class="text-ink-muted"><i class="fa-solid {{ $icon }} mr-2 w-4"></i>{{ $label }}</dt>
                            <dd class="font-semibold">A${{ number_format($amount, 2) }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="bg-gradient-to-br from-[#ff6b35] to-[#f7931e] px-5 py-4 text-white">
                    <div class="flex items-center justify-between">
                        <span class="text-lg font-bold"><i class="fa-solid fa-credit-card mr-2"></i>Total Authorised</span>
                        <span class="text-2xl font-bold">A${{ number_format($order->gross_price, 2) }}</span>
                    </div>
                    <p class="mt-1 text-xs opacity-75"><i class="fa-solid fa-shield-halved mr-1"></i>Payment processed securely via Stripe</p>
                </div>
            </section>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-2 rounded-full bg-gradient-to-br from-[#28a745] to-[#218838] px-8 py-3 text-lg font-bold text-white shadow-[0_4px_15px_rgba(40,167,69,0.3)] hover:brightness-105">
                    <i class="fa-solid fa-truck"></i>Track Orders
                </a>
                @if ($order->invoice_url)
                    <a href="{{ $order->invoice_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full border-2 border-gray-300 px-8 py-3 text-lg font-semibold text-ink-soft hover:bg-gray-50">
                        <i class="fa-solid fa-file-invoice"></i>Download Invoice
                    </a>
                @endif
            </div>

            <p class="mt-8 flex items-start gap-2 rounded-2xl bg-gradient-to-br from-[#e3f2fd] to-[#bbdefb] px-5 py-4 text-sm text-[#1976d2]">
                <i class="fa-solid fa-circle-info mt-0.5"></i>You'll get a notification when the store accepts your order. Keep this order number for your reference.
            </p>
        </div>
    </div>
</x-layouts.public>
