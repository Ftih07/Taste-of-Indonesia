{{-- Site navigation. Counts and role flags come from App\View\Composers\NavbarComposer ($nav). --}}
@php
    $links = [
        ['label' => 'Explore', 'url' => route('tokorestoran'), 'active' => request()->routeIs('tokorestoran', 'business.*')],
        ['label' => 'Events', 'url' => route('home').'#calendar', 'active' => request()->routeIs('events.*')],
        ['label' => 'News', 'url' => route('news.index'), 'active' => request()->routeIs('news.*')],
        ['label' => 'About', 'url' => route('home').'#about', 'active' => false],
    ];
@endphp

<header x-data="{ mobile: false }" class="sticky top-0 z-40 border-b border-ink/5 bg-white/90 backdrop-blur">
    <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8" aria-label="Main">
        <a href="{{ route('home') }}" class="shrink-0 font-display text-xl font-bold leading-none">
            <span class="text-brand-500">Taste</span> of Indonesia
        </a>

        <ul class="hidden items-center gap-1 md:flex">
            @foreach ($links as $link)
                <li>
                    <a href="{{ $link['url'] }}" @class([
                        'rounded-full px-4 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-700' => $link['active'],
                        'text-ink-soft hover:bg-ink/5 hover:text-ink' => ! $link['active'],
                    ]) @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                </li>
            @endforeach
        </ul>

        <div class="flex items-center gap-2">
            @auth
                <button type="button" @click="$store.cart.open = true" class="btn-ghost relative !px-3" aria-label="Open cart">
                    <i class="fa-solid fa-bag-shopping text-lg"></i>
                    <span x-cloak x-show="$store.cart.count > 0" x-text="$store.cart.count"
                          class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-brand-500 px-1 text-[11px] font-bold text-white"></span>
                </button>

                <button type="button" @click="$store.notifications.show()" class="btn-ghost relative !px-3" aria-label="Open notifications"
                        x-init="$store.notifications.unread = {{ (int) $nav['notifications'] }}">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <span x-cloak x-show="$store.notifications.unread > 0" x-text="$store.notifications.unread"
                          class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-brand-500 px-1 text-[11px] font-bold text-white"></span>
                </button>

                @php $alerts = $nav['messages']; @endphp
                <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" class="btn-ghost relative !px-2 !py-1.5" :aria-expanded="open" aria-haspopup="menu">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-ink text-sm font-semibold text-white">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <i class="fa-solid fa-chevron-down text-xs"></i>
                        @if ($alerts > 0)
                            <span class="absolute right-1 top-1 h-2.5 w-2.5 rounded-full bg-brand-500 ring-2 ring-white" aria-label="{{ $alerts }} unread"></span>
                        @endif
                    </button>

                    <div x-cloak x-show="open" x-transition.origin.top.right @click.outside="open = false" role="menu"
                         class="absolute right-0 mt-2 w-64 overflow-hidden rounded-2xl bg-white py-2 shadow-card ring-1 ring-ink/5">
                        <p class="truncate px-4 pb-2 pt-1 text-xs text-ink-muted">Signed in as <span class="font-medium text-ink">{{ auth()->user()->name }}</span></p>

                        @php
                            $menu = [
                                ['My orders', route('orders.index'), 'fa-receipt', $nav['activeOrders']],
                                ['Messages', route($nav['chatRoute']), 'fa-comments', $nav['messages']],
                                ['Profile', route('profile.edit'), 'fa-user', 0],
                            ];
                        @endphp
                        @foreach ($menu as [$label, $url, $icon, $count])
                            <a href="{{ $url }}" role="menuitem" class="flex items-center gap-3 px-4 py-2 text-sm text-ink-soft hover:bg-sand hover:text-ink">
                                <i class="fa-solid {{ $icon }} w-4 text-center text-ink-muted"></i>
                                <span class="flex-1">{{ $label }}</span>
                                @if ($count > 0)
                                    <span class="badge bg-brand-100 text-brand-700">{{ $count }}</span>
                                @endif
                            </a>
                        @endforeach

                        <div class="my-2 border-t border-ink/5"></div>

                        @if ($nav['isSeller'])
                            <a href="{{ route('dashboard') }}" role="menuitem" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-ink hover:bg-sand">
                                <i class="fa-solid fa-store w-4 text-center text-brand-500"></i> Seller dashboard
                            </a>
                        @elseif ($nav['canStartSelling'])
                            <a href="{{ route('business.register') }}" role="menuitem" class="flex items-center gap-3 px-4 py-2 text-sm text-ink-soft hover:bg-sand hover:text-ink">
                                <i class="fa-solid fa-store w-4 text-center text-brand-500"></i> Register your business
                            </a>
                            <a href="{{ route('business.claim') }}" role="menuitem" class="flex items-center gap-3 px-4 py-2 text-sm text-ink-soft hover:bg-sand hover:text-ink">
                                <i class="fa-solid fa-hand-pointer w-4 text-center text-brand-500"></i> Claim a listed business
                            </a>
                        @endif
                        @if ($nav['isPartner'])
                            <a href="{{ route('partner.orders.index') }}" role="menuitem" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-ink hover:bg-sand">
                                <i class="fa-solid fa-motorcycle w-4 text-center text-brand-500"></i> Courier deliveries
                            </a>
                        @endif

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem" class="flex w-full items-center gap-3 px-4 py-2 text-left text-sm text-ink-soft hover:bg-sand hover:text-ink">
                                <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center text-ink-muted"></i> Sign out
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn-ghost hidden sm:inline-flex">Sign in</a>
                <a href="{{ route('register') }}" class="btn-primary hidden sm:inline-flex">Create account</a>
            @endauth

            <button type="button" class="btn-ghost !px-3 md:hidden" @click="mobile = !mobile" :aria-expanded="mobile" aria-label="Toggle menu">
                <i class="fa-solid" :class="mobile ? 'fa-xmark' : 'fa-bars'"></i>
            </button>
        </div>
    </nav>

    <ul x-cloak x-show="mobile" x-transition class="border-t border-ink/5 bg-white px-4 py-3 md:hidden">
        @foreach ($links as $link)
            <li><a href="{{ $link['url'] }}" class="block rounded-xl px-3 py-2.5 font-medium {{ $link['active'] ? 'bg-brand-50 text-brand-700' : 'text-ink-soft' }}">{{ $link['label'] }}</a></li>
        @endforeach
        @guest
            <li class="mt-2 flex gap-2 border-t border-ink/5 pt-3">
                <a href="{{ route('login') }}" class="btn-secondary flex-1">Sign in</a>
                <a href="{{ route('register') }}" class="btn-primary flex-1">Create account</a>
            </li>
        @endguest
    </ul>
</header>
