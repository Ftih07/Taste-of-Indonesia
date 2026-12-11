{{-- Shell for the seller dashboard and the courier portal. Sidebar data comes from App\View\Composers\DashboardComposer ($panel). --}}
@props(['title' => null, 'area' => 'seller'])

@php
    $business = $panel['business'] ?? null;

    $items = $area === 'partner'
        ? [
            ['Deliveries', route('partner.orders.index'), 'fa-motorcycle', request()->routeIs('partner.orders.*'), $panel['activeDeliveries'] ?? 0],
            ['Messages', route('chat.partner'), 'fa-comments', request()->routeIs('chat.partner'), $panel['messages'] ?? 0],
        ]
        : [
            ['Overview', route('dashboard'), 'fa-chart-line', request()->routeIs('dashboard'), 0],
            ['Orders', route('dashboard.orders'), 'fa-receipt', request()->routeIs('dashboard.orders', 'dashboard.orders.show'), $panel['newOrders'] ?? 0],
            // Only for stores that are a pickup location of a virtual store.
            ...(($panel['hostsPickups'] ?? false) || ($panel['readyPickups'] ?? 0) > 0
                ? [['Pickups here', route('dashboard.pickups'), 'fa-box-open', request()->routeIs('dashboard.pickups'), $panel['readyPickups'] ?? 0]]
                : []),
            ['Menu', route('dashboard.product'), 'fa-utensils', request()->routeIs('dashboard.product*'), 0],
            ['Delivery & pickup', route('dashboard.orders.shipping'), 'fa-truck-fast', request()->routeIs('dashboard.orders.shipping'), 0],
            ['Payouts', route('dashboard.payouts'), 'fa-building-columns', request()->routeIs('dashboard.payouts'), 0],
            ['Store profile', route('dashboard.business'), 'fa-store', request()->routeIs('dashboard.business'), 0],
            ['Reviews', route('dashboard.testimonial'), 'fa-star', request()->routeIs('dashboard.testimonial'), 0],
            ['Messages', route('chat.seller'), 'fa-comments', request()->routeIs('chat.seller'), $panel['messages'] ?? 0],
        ];
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">

    <title>{{ $title ? $title.' · ' : '' }}{{ $area === 'partner' ? 'Courier portal' : 'Seller dashboard' }} · Taste of Indonesia</title>
    <link rel="icon" href="{{ asset('assets/images/logo/logo.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body x-data="{ menu: false }" x-on:keydown.escape.window="menu = false" class="min-h-screen">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:shadow-card">Skip to content</a>

    {{-- Mobile top bar --}}
    <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-ink/5 bg-white/90 px-4 backdrop-blur lg:hidden">
        <button type="button" class="btn-ghost -ml-2 !px-3" x-on:click="menu = true" aria-label="Open menu">
            <i class="fa-solid fa-bars text-lg"></i>
        </button>
        <a href="{{ $area === 'partner' ? route('partner.orders.index') : route('dashboard') }}" class="truncate font-display text-lg font-bold">
            <span class="text-brand-500">Taste</span> of Indonesia
        </a>
        <button type="button" class="btn-ghost relative ml-auto !px-3" x-on:click="$store.notifications.show()" aria-label="Open notifications">
            <i class="fa-regular fa-bell text-lg"></i>
            <span x-cloak x-show="$store.notifications.unread > 0" x-text="$store.notifications.unread"
                  class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-brand-500 px-1 text-[11px] font-bold text-white"></span>
        </button>
        @php $alerts = collect($items)->sum(fn ($item) => $item[4]); @endphp
        @if ($alerts > 0)
            <span class="grid h-6 min-w-6 place-items-center rounded-full bg-ink px-1.5 text-xs font-bold text-white" title="New orders and messages">{{ $alerts }}</span>
        @endif
    </header>

    {{-- Backdrop for the mobile menu --}}
    <div x-cloak x-show="menu" x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" x-on:click="menu = false"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-ink text-white transition-transform lg:translate-x-0"
           :class="menu && '!translate-x-0'" aria-label="Dashboard">
        <div class="flex items-center justify-between px-6 pb-4 pt-6">
            <a href="{{ route('home') }}" class="font-display text-xl font-bold leading-none">
                <span class="text-brand-400">Taste</span> of Indonesia
            </a>
            <button type="button" class="text-white/60 hover:text-white lg:hidden" x-on:click="menu = false" aria-label="Close menu">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        {{-- Who is signed in --}}
        <div class="mx-4 flex items-center gap-3 rounded-2xl bg-white/5 p-3">
            @if ($business?->logo)
                <img src="{{ asset('storage/'.$business->logo) }}" alt="" class="h-10 w-10 shrink-0 rounded-xl bg-white object-cover"
                     onerror="this.replaceWith(Object.assign(document.createElement('span'), { className: 'grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-500 font-display font-bold', textContent: @js(mb_strtoupper(mb_substr($business->name, 0, 1))) }))">
            @else
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-500 font-display font-bold">
                    {{ mb_strtoupper(mb_substr($area === 'partner' ? ($panel['user']->name ?? '?') : ($business->name ?? '?'), 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold">{{ $area === 'partner' ? ($panel['user']->name ?? '') : ($business->name ?? '') }}</p>
                <p class="text-xs text-white/50">{{ $area === 'partner' ? 'Courier' : 'Seller dashboard' }}</p>
            </div>
        </div>

        <nav class="mt-4 flex-1 overflow-y-auto px-3">
            <ul class="space-y-1">
                @foreach ($items as [$label, $url, $icon, $active, $count])
                    <li>
                        <a href="{{ $url }}" @class([
                            'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-white/10 text-white' => $active,
                            'text-white/65 hover:bg-white/5 hover:text-white' => ! $active,
                        ]) @if ($active) aria-current="page" @endif>
                            <i @class(['fa-solid w-5 text-center', $icon, 'text-brand-400' => $active])></i>
                            <span class="flex-1">{{ $label }}</span>
                            @if ($count > 0)
                                <span class="grid h-5 min-w-5 place-items-center rounded-full bg-brand-500 px-1.5 text-[11px] font-bold text-white">{{ $count }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="space-y-1 border-t border-white/10 px-3 py-4 text-sm">
            @if ($area === 'seller' && $business?->slug)
                <a href="{{ route('business.show', $business->slug) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl px-3 py-2 text-white/65 hover:bg-white/5 hover:text-white">
                    <i class="fa-solid fa-arrow-up-right-from-square w-5 text-center"></i>View my store
                </a>
            @endif
            <button type="button" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-white/65 hover:bg-white/5 hover:text-white"
                    x-init="$store.notifications.unread = {{ (int) ($panel['notifications'] ?? 0) }}" x-on:click="menu = false; $store.notifications.show()">
                <i class="fa-solid fa-bell w-5 text-center"></i><span class="flex-1 text-left">Notifications</span>
                <span x-cloak x-show="$store.notifications.unread > 0" x-text="$store.notifications.unread"
                      class="grid h-5 min-w-5 place-items-center rounded-full bg-brand-500 px-1.5 text-[11px] font-bold text-white"></span>
            </button>
            @if ($area === 'seller')
                <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-white/65 hover:bg-white/5 hover:text-white">
                    <i class="fa-solid fa-house w-5 text-center"></i>Back to the site
                </a>
            @endif
            <form method="POST" action="{{ $area === 'partner' ? route('partner.logout') : route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-white/65 hover:bg-white/5 hover:text-white">
                    <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i>Sign out
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-72">
        <x-site.flash />
        <main id="main" class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
            {{ $slot }}
        </main>
    </div>

    <x-notifications.drawer />

    @stack('scripts')
    @livewireScripts
</body>
</html>
