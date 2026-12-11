@use('App\Enums\DeliveryStatus')
<x-layouts.dashboard title="Deliveries" area="partner">
    <x-dashboard.header title="Deliveries" subtitle="Orders assigned to you. Collect them from the store, then mark them delivered." />

    <nav class="mb-6 flex w-fit gap-1 rounded-full bg-white p-1 shadow-card" aria-label="Deliveries">
        @foreach (['active' => 'To deliver', 'delivered' => 'Delivered', 'all' => 'All'] as $key => $label)
            <a href="{{ route('partner.orders.index', $key === 'active' ? [] : ['tab' => $key]) }}"
               @class(['flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink text-white' => $tab === $key, 'text-ink-soft hover:text-ink' => $tab !== $key])
               @if ($tab === $key) aria-current="page" @endif>
                {{ $label }}
                @if ($counts[$key] > 0)
                    <span @class(['rounded-full px-1.5 text-xs', 'bg-brand-500 text-white' => $key === 'active', 'opacity-60' => $key !== 'active'])>{{ $counts[$key] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <div class="card px-6 py-16 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-2xl text-brand-500"><i class="fa-solid fa-motorcycle"></i></span>
            <h2 class="mt-5 text-xl font-bold">{{ $tab === 'active' ? 'Nothing to deliver right now' : 'No deliveries yet' }}</h2>
            <p class="mt-2 text-sm text-ink-muted">You'll get a notification when the Taste of Indonesia team assigns you an order.</p>
        </div>
    @else
        <ul class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($orders as $order)
                @php $store = $order->pickupBusiness ?? $order->business; @endphp
                <li>
                    <a href="{{ route('partner.orders.show', $order->id) }}"
                       @class(['card block p-5 transition hover:-translate-y-0.5 hover:shadow-lg', 'ring-2 ring-brand-500' => $order->delivery_status === DeliveryStatus::OnDelivery])>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold">#{{ $order->order_number }}</p>
                                <p class="text-xs text-ink-muted">{{ $order->created_at->timezone(config('marketplace.timezone'))->format('d M, H:i') }} · {{ $order->items->sum('quantity') }} {{ Str::plural('item', $order->items->sum('quantity')) }}</p>
                            </div>
                            <x-order-status :status="$order->delivery_status" />
                        </div>
                        <ol class="mt-4 space-y-3 text-sm">
                            <li class="flex gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-50 text-xs text-brand-600"><i class="fa-solid fa-store"></i></span>
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ $store->name ?? 'Store' }}</span>
                                    <span class="block truncate text-ink-muted">{{ $store->address ?? '' }}</span>
                                </span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-emerald-50 text-xs text-emerald-600"><i class="fa-solid fa-location-dot"></i></span>
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ $order->user->name ?? 'Customer' }}</span>
                                    <span class="block truncate text-ink-muted">{{ $order->shipping_address ?: 'No address given' }}</span>
                                </span>
                            </li>
                        </ol>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-layouts.dashboard>
