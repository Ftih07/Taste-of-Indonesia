{{-- Virtual stores' orders that customers collect at this store. No prices: the host only hands the order over. --}}
<x-layouts.dashboard title="Pickups here">
    <x-dashboard.header title="Pickups here"
        subtitle="Orders from partner stores that customers collect at {{ $business->name }}. Check the order number, hand it over, then mark it collected." />

    @include('dashboard.orders.partials.errors')

    @if ($virtualStores->isNotEmpty())
        <p class="mb-4 text-sm text-ink-muted">
            <i class="fa-solid fa-handshake mr-1 text-brand-500"></i>
            Pickup point for {{ $virtualStores->join(', ', ' and ') }}.
        </p>
    @endif

    <nav class="mb-6 flex gap-1 overflow-x-auto rounded-full bg-white p-1 shadow-card lg:w-fit" aria-label="Pickup status">
        @foreach (['ready' => 'Ready to collect', 'collected' => 'Collected'] as $value => $label)
            <a href="{{ route('dashboard.pickups', ['tab' => $value]) }}"
               @class(['flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink text-white' => $tab === $value, 'text-ink-soft hover:text-ink' => $tab !== $value])
               @if ($tab === $value) aria-current="page" @endif>
                {{ $label }}
                @if ($value === 'ready' && $readyCount > 0)
                    <span class="rounded-full bg-brand-500 px-1.5 text-xs text-white">{{ $readyCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <div class="card px-6 py-16 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-2xl text-brand-500"><i class="fa-solid fa-box-open"></i></span>
            <h2 class="mt-5 text-xl font-bold">{{ $tab === 'ready' ? 'Nothing to collect right now' : 'No collected orders yet' }}</h2>
            <p class="mx-auto mt-2 max-w-sm text-sm text-ink-muted">
                {{ $tab === 'ready'
                    ? 'When a partner store accepts an order that a customer will collect here, it shows up on this page and you get a notification.'
                    : 'Orders you hand over appear here.' }}
            </p>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($orders as $order)
                <li class="card grid grid-cols-1 gap-4 p-5 lg:grid-cols-[12rem_minmax(0,1fr)_auto] lg:items-start">
                    <div>
                        <p class="font-display text-xl font-bold">#{{ $order->order_number }}</p>
                        <p class="text-xs text-ink-muted">
                            {{ $tab === 'ready' ? 'Ordered' : 'Collected' }}
                            {{ ($tab === 'ready' ? $order->created_at : $order->updated_at)->timezone(config('marketplace.timezone'))->format('d M Y, H:i') }}
                        </p>
                    </div>

                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $order->user->name ?? 'Customer' }}</span>
                            <span class="badge bg-sand text-ink-soft"><i class="fa-solid fa-store text-[10px]"></i>from {{ $order->business->name ?? 'a partner store' }}</span>
                        </p>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($order->items as $item)
                                <li>
                                    <span class="font-semibold">{{ $item->quantity }}×</span> {{ $item->display_name }}
                                    @foreach ($item->options_for_view as $group)
                                        <span class="block pl-6 text-xs text-ink-muted">{{ $group['group_name'] ?? 'Options' }}: {{ collect($group['items'] ?? [])->pluck('name')->filter()->join(', ') }}</span>
                                    @endforeach
                                    @if ($item->note)
                                        <span class="block pl-6 text-xs text-ink-muted">Note: {{ $item->note }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="flex items-center lg:justify-end">
                        @if ($tab === 'ready')
                            <form method="POST" action="{{ route('dashboard.pickups.collected', $order) }}"
                                  x-data x-on:submit="if (! confirm(@js('Hand over order #'.$order->order_number.' to '.($order->user->name ?? 'the customer').'?'))) $event.preventDefault()">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-primary !px-4 !py-2"><i class="fa-solid fa-check"></i>Collected</button>
                            </form>
                        @else
                            <span class="badge bg-emerald-50 text-emerald-700"><i class="fa-solid fa-check text-[10px]"></i>Collected</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-layouts.dashboard>
