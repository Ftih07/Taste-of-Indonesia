<x-layouts.dashboard :title="'Delivery #'.$order->order_number" area="partner">
    @php
        $store = $order->pickupBusiness ?? $order->business;
        $mapsLink = fn ($lat, $lng, $address) => 'https://www.google.com/maps/dir/?api=1&destination='.($lat && $lng ? $lat.','.$lng : urlencode((string) $address));
        $customerPhone = $order->user?->contact ? preg_replace('/[^\d+]/', '', $order->user->contact) : null;
        $current = array_search(\App\Enums\DeliveryStatus::tryFrom((string) $order->delivery_status), $timeline, true);
        $stops = [
            [
                'Pick up from', $store->name ?? 'Store', $store->address ?? '', 'fa-store', 'bg-brand-50 text-brand-600',
                $mapsLink($store->latitude ?? null, $store->longitude ?? null, $store->address ?? ''),
                $store?->phoneLink(), 'Call the store', null,
            ],
            [
                'Deliver to', $order->user->name ?? 'Customer', $order->shipping_address ?: 'No address given', 'fa-location-dot', 'bg-emerald-50 text-emerald-600',
                $mapsLink($order->shipping_lat, $order->shipping_lng, $order->shipping_address),
                $customerPhone ? 'tel:'.$customerPhone : null, 'Call the customer', $order->delivery_note,
            ],
        ];
    @endphp

    <x-dashboard.header :title="'Delivery #'.$order->order_number" :back="route('partner.orders.index')"
                        :subtitle="'Ordered '.$order->created_at->timezone(config('marketplace.timezone'))->format('l j F, H:i')">
        <x-slot:actions>
            <x-order-status :status="$order->delivery_status" class="px-3 py-1 text-sm" />
        </x-slot:actions>
    </x-dashboard.header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="text-xl font-bold">Route</h2>
                <ol class="mt-4">
                    @foreach ($stops as [$heading, $name, $address, $icon, $tone, $directions, $phone, $phoneLabel, $note])
                        <li class="relative flex gap-4 pb-6 last:pb-0">
                            @unless ($loop->last)<span class="absolute left-5 top-11 h-[calc(100%-2.75rem)] w-0.5 bg-ink/10"></span>@endunless
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $tone }}"><i class="fa-solid {{ $icon }}"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">{{ $heading }}</p>
                                <p class="font-semibold">{{ $name }}</p>
                                <p class="text-sm text-ink-soft">{{ $address }}</p>
                                @if ($note)
                                    <p class="mt-2 rounded-lg bg-saffron/15 px-3 py-2 text-sm"><i class="fa-solid fa-note-sticky mr-1 text-amber-600"></i>{{ $note }}</p>
                                @endif
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ $directions }}" target="_blank" rel="noopener" class="btn-secondary !px-4 !py-1.5 text-xs"><i class="fa-solid fa-diamond-turn-right"></i>Directions</a>
                                    @if ($phone)
                                        <a href="{{ $phone }}" class="btn-secondary !px-4 !py-1.5 text-xs" target="{{ str_starts_with($phone, 'https://') ? '_blank' : '_self' }}" rel="noopener"><i class="fa-solid fa-phone"></i>{{ $phoneLabel }}</a>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card p-6" x-data="{ checked: [] }">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold">Check the order</h2>
                    <span class="text-sm text-ink-muted"><span x-text="checked.length"></span> / {{ $order->items->count() }}</span>
                </div>
                <p class="mt-1 text-sm text-ink-muted">Tick each item when you collect it from the store.</p>
                <ul class="mt-4 divide-y divide-ink/5">
                    @foreach ($order->items as $item)
                        <li>
                            <label class="flex cursor-pointer items-start gap-3 py-3">
                                <input type="checkbox" value="{{ $item->id }}" x-model="checked" class="mt-1 h-5 w-5 rounded border-ink/20 text-emerald-500 focus:ring-emerald-500">
                                <span class="min-w-0 flex-1">
                                    <span class="font-semibold">{{ $item->quantity }}× {{ $item->product->name ?? 'Deleted product' }}</span>
                                    @foreach ($item->options_for_view as $group)
                                        <span class="block text-sm text-ink-muted">{{ $group['group_name'] ?? 'Options' }}: {{ collect($group['items'])->pluck('name')->filter()->join(', ') }}</span>
                                    @endforeach
                                    @if ($item->note)
                                        <span class="block text-sm text-ink-muted"><i class="fa-solid fa-note-sticky mr-1"></i>{{ $item->note }}</span>
                                    @endif
                                    @if ($item->unavailable_preference)
                                        <span class="block text-xs text-ink-muted">If unavailable: {{ $item->unavailable_preference }}</span>
                                    @endif
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-8">
            <section class="card p-6 {{ $nextStatuses ? 'ring-2 ring-brand-500' : '' }}">
                @if ($nextStatuses)
                    @php $next = $nextStatuses[0]; @endphp
                    <h2 class="text-xl font-bold">{{ $next === \App\Enums\DeliveryStatus::OnDelivery ? 'Collected the order?' : 'Handed it over?' }}</h2>
                    <p class="mt-2 text-sm text-ink-muted">
                        {{ $next === \App\Enums\DeliveryStatus::OnDelivery
                            ? 'Tap when you have the order and are on your way. The customer is told it is coming.'
                            : 'Tap once the customer has the order. This completes the delivery.' }}
                    </p>
                    <form method="POST" action="{{ route('partner.orders.status', $order) }}" class="mt-5"
                          @if ($next === \App\Enums\DeliveryStatus::Delivered) x-data x-on:submit="if (! confirm('Mark this order as delivered?')) $event.preventDefault()" @endif>
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="delivery_status" value="{{ $next->value }}" class="btn-primary w-full !py-3 text-base">
                            @if ($next === \App\Enums\DeliveryStatus::OnDelivery)
                                <i class="fa-solid fa-motorcycle"></i>Picked up, on my way
                            @else
                                <i class="fa-solid fa-house-circle-check"></i>Delivered
                            @endif
                        </button>
                    </form>
                @elseif ($order->delivery_status === 'delivered')
                    <h2 class="text-xl font-bold">Delivered</h2>
                    <p class="mt-2 text-sm text-ink-muted">Thanks! This delivery is complete.</p>
                @elseif ($order->delivery_status === 'canceled')
                    <h2 class="text-xl font-bold">Canceled</h2>
                    <p class="mt-2 text-sm text-ink-muted">This order was canceled. No need to deliver it.</p>
                @else
                    <h2 class="text-xl font-bold">Not ready yet</h2>
                    <p class="mt-2 text-sm text-ink-muted">You can start once the order is assigned to you.</p>
                @endif
                @error('delivery_status')<p class="mt-3 text-sm text-red-600">{{ $message }}</p>@enderror
            </section>

            @if ($order->delivery_status !== 'canceled')
                <section class="card p-6">
                    <h2 class="text-lg font-bold">Progress</h2>
                    <ol class="mt-4">
                        @foreach ($timeline as $i => $step)
                            @php $done = $current !== false && $i <= $current; @endphp
                            <li class="relative flex gap-3 pb-5 last:pb-0">
                                @unless ($loop->last)
                                    <span @class(['absolute left-[11px] top-6 h-[calc(100%-1rem)] w-0.5', 'bg-emerald-500' => $current !== false && $i < $current, 'bg-ink/10' => ! ($current !== false && $i < $current)])></span>
                                @endunless
                                <span @class(['relative grid h-6 w-6 shrink-0 place-items-center rounded-full text-[11px]', 'bg-emerald-500 text-white' => $done, 'bg-sand text-ink-muted ring-1 ring-ink/10' => ! $done])>
                                    @if ($done)<i class="fa-solid fa-check"></i>@else{{ $i + 1 }}@endif
                                </span>
                                <span @class(['text-sm', 'font-semibold' => $i === $current, 'text-ink-muted' => ! $done])>
                                    {{ match ($step) {
                                        \App\Enums\DeliveryStatus::Waiting => 'Order placed',
                                        \App\Enums\DeliveryStatus::Confirmed => 'Accepted by the store',
                                        \App\Enums\DeliveryStatus::Assigned => 'Assigned to you',
                                        \App\Enums\DeliveryStatus::OnDelivery => 'On the way',
                                        \App\Enums\DeliveryStatus::Delivered => 'Delivered',
                                        default => $step->label(),
                                    } }}
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <a href="{{ route('chat.partner') }}" class="btn-secondary w-full"><i class="fa-regular fa-comments"></i>Messages</a>
        </aside>
    </div>
</x-layouts.dashboard>
