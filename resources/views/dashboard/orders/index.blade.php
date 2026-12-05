@use('App\Enums\DeliveryStatus')
@use('App\Enums\PaymentStatus')
<x-layouts.dashboard title="Orders">
    @php
        $tabs = [
            '' => ['All', $counts->sum()],
            'waiting' => ['New', $counts['waiting'] ?? 0],
            'confirmed' => ['Accepted', $counts['confirmed'] ?? 0],
            'assigned' => ['Courier assigned', $counts['assigned'] ?? 0],
            'on_delivery' => ['On the way', $counts['on_delivery'] ?? 0],
            'delivered' => ['Completed', $counts['delivered'] ?? 0],
            'canceled' => ['Canceled', $counts['canceled'] ?? 0],
        ];
        $current = (string) request('status');
    @endphp

    <x-dashboard.header title="Orders" subtitle="Accept new orders, then keep customers updated until they have their food.">
        <x-slot:actions>
            <a href="{{ route('dashboard.orders.shipping') }}" class="btn-secondary"><i class="fa-solid fa-truck-fast"></i>Delivery & pickup settings</a>
        </x-slot:actions>
    </x-dashboard.header>

    @include('dashboard.orders.partials.errors')

    <nav class="mb-4 flex gap-1 overflow-x-auto rounded-full bg-white p-1 shadow-card lg:w-fit" aria-label="Order status">
        @foreach ($tabs as $value => [$label, $count])
            <a href="{{ route('dashboard.orders', array_filter([...request()->except('status', 'page'), 'status' => $value])) }}"
               @class(['flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink text-white' => $current === $value, 'text-ink-soft hover:text-ink' => $current !== $value])
               @if ($current === $value) aria-current="page" @endif>
                {{ $label }}
                @if ($count > 0)
                    <span @class(['rounded-full px-1.5 text-xs', 'bg-brand-500 text-white' => $value === 'waiting', 'opacity-60' => $value !== 'waiting'])>{{ $count }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('dashboard.orders') }}" class="card mb-6 grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_11rem_10rem_10rem_auto]"
          x-on:change="$el.requestSubmit()">
        @if ($current !== '')<input type="hidden" name="status" value="{{ $current }}">@endif
        <label class="relative block">
            <span class="sr-only">Search orders</span>
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-muted"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Order number, customer or product" class="input pl-11">
        </label>
        <select name="delivery_option" class="input" aria-label="Pickup or delivery">
            <option value="">Pickup & delivery</option>
            <option value="pickup" @selected(request('delivery_option') === 'pickup')>Pickup</option>
            <option value="delivery" @selected(request('delivery_option') === 'delivery')>Delivery</option>
        </select>
        <label class="block"><span class="sr-only">From</span><input type="date" name="date_from" value="{{ request('date_from') }}" class="input" title="From"></label>
        <label class="block"><span class="sr-only">Until</span><input type="date" name="date_to" value="{{ request('date_to') }}" class="input" title="Until"></label>
        @if ($filtered)
            <a href="{{ route('dashboard.orders', array_filter(['status' => $current])) }}" class="btn-ghost">Clear</a>
        @else
            <button type="submit" class="btn-secondary lg:hidden">Search</button>
        @endif
    </form>

    @if ($orders->isEmpty())
        <div class="card px-6 py-16 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-2xl text-brand-500"><i class="fa-solid fa-receipt"></i></span>
            @if ($counts->sum() === 0)
                <h2 class="mt-5 text-xl font-bold">No orders yet</h2>
                <p class="mx-auto mt-2 max-w-sm text-sm text-ink-muted">Orders appear here as soon as a customer pays. Make sure your products are on sale and pickup or delivery is switched on.</p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('dashboard.product') }}" class="btn-primary">Manage menu</a>
                    <a href="{{ route('dashboard.orders.shipping') }}" class="btn-secondary">Delivery & pickup</a>
                </div>
            @else
                <h2 class="mt-5 text-xl font-bold">No orders here</h2>
                <p class="mt-2 text-sm text-ink-muted">Try another tab or clear the filters.</p>
            @endif
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($orders as $order)
                @php
                    $pickup = $order->delivery_option === 'pickup';
                    $isNew = $order->delivery_status === DeliveryStatus::Waiting && $order->payment?->status === PaymentStatus::Pending;
                    $next = \App\Support\OrderStatusFlow::forSeller($order);
                    $courier = \App\Support\OrderStatusFlow::isCourierOrder($order) && in_array($order->delivery_status, [DeliveryStatus::Confirmed, DeliveryStatus::Assigned, DeliveryStatus::OnDelivery], true);
                @endphp
                <li @class(['card grid grid-cols-1 gap-4 p-5 lg:grid-cols-[11rem_minmax(0,1fr)_8rem_auto] lg:items-center', 'ring-2 ring-brand-500' => $isNew])>
                    <div>
                        <a href="{{ route('dashboard.orders.show', $order->id) }}" class="font-semibold hover:text-brand-600">#{{ $order->order_number }}</a>
                        <p class="text-xs text-ink-muted">{{ $order->created_at->timezone(config('marketplace.timezone'))->format('d M Y, H:i') }}</p>
                        @if ($isNew && ($deadline = $order->acceptDeadline()))
                            <p class="mt-1 text-xs font-semibold text-brand-700"><i class="fa-regular fa-clock mr-1"></i>Accept by {{ $deadline->timezone(config('marketplace.timezone'))->format('D H:i') }}</p>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $order->user->name ?? 'Customer' }}</span>
                            <span class="badge bg-sand text-ink-soft"><i class="fa-solid {{ $pickup ? 'fa-store' : 'fa-truck' }} text-[10px]"></i>{{ $pickup ? 'Pickup' : 'Delivery' }}</span>
                            <x-order-status :status="$order->delivery_status" :pickup="$pickup" />
                        </p>
                        <p class="mt-1 truncate text-sm text-ink-muted">
                            {{ $order->items->map(fn ($item) => $item->quantity.'× '.($item->product->name ?? 'Deleted product'))->join(', ') }}
                        </p>
                    </div>

                    <p class="font-display text-lg font-bold lg:text-right">
                        A${{ number_format($order->total_price - $order->order_fee, 2) }}
                        <span class="block font-sans text-xs font-normal text-ink-muted">your payout</span>
                    </p>

                    <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                        @if ($isNew)
                            <a href="{{ route('dashboard.orders.show', $order->id) }}" class="btn-primary !px-4 !py-2"><i class="fa-solid fa-bell-concierge"></i>Review & accept</a>
                        @elseif ($courier)
                            <span class="text-sm text-ink-muted"><i class="fa-solid fa-motorcycle mr-1"></i>{{ $order->partner ? 'Courier: '.$order->partner->name : 'Waiting for a courier' }}</span>
                        @elseif ($next)
                            <form method="POST" action="{{ route('dashboard.orders.updateStatus', $order->id) }}" class="flex flex-wrap gap-2">
                                @csrf
                                @method('PATCH')
                                @foreach ($next as $status)
                                    <button type="submit" name="delivery_status" value="{{ $status->value }}" @class(['!px-4 !py-2', 'btn-primary' => $loop->first, 'btn-secondary' => ! $loop->first])>
                                        @if ($status === DeliveryStatus::OnDelivery)
                                            <i class="fa-solid fa-truck"></i>Out for delivery
                                        @else
                                            <i class="fa-solid fa-check"></i>{{ $pickup ? 'Collected' : 'Delivered' }}
                                        @endif
                                    </button>
                                @endforeach
                            </form>
                        @endif
                        <a href="{{ route('dashboard.orders.show', $order->id) }}" class="btn-ghost !px-3" aria-label="Open order #{{ $order->order_number }}"><i class="fa-solid fa-chevron-right"></i></a>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-layouts.dashboard>
