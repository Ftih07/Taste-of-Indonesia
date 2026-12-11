<x-layouts.public description="Find authentic Indonesian restaurants, grocery shops and events across Australia, read reviews and order online.">
    <x-slot:head>
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'Taste of Indonesia',
                'url' => route('home'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => route('tokorestoran').'?keyword={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
        </script>
    </x-slot:head>

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-white">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-24">
            <div>
                <p class="eyebrow">Indonesian food in Australia</p>
                <h1 class="mt-3 text-5xl font-bold leading-[1.05] sm:text-6xl">Find a taste of <span class="text-brand-500">home</span>, wherever you are.</h1>
                <p class="mt-5 max-w-xl text-lg text-ink-soft">Indonesian restaurants, grocery shops and events across Australia — with menus, reviews and online ordering in one place.</p>

                <form method="GET" action="{{ route('tokorestoran') }}" class="mt-8 flex max-w-xl gap-2 rounded-full bg-white p-1.5 shadow-card ring-1 ring-ink/5" role="search">
                    <label class="relative block flex-1">
                        <span class="sr-only">Search by name or city</span>
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-muted"></i>
                        <input type="search" name="keyword" placeholder="Rendang, Melbourne, grocery…" class="w-full rounded-full border-0 py-3 pl-11 pr-4 focus:ring-0">
                    </label>
                    <button type="submit" class="btn-primary">Search</button>
                </form>

                <dl class="mt-10 flex flex-wrap gap-x-10 gap-y-4">
                    @foreach ([['places', 'places listed'], ['orderable', 'take online orders'], ['cities', 'cities']] as [$key, $label])
                        <div>
                            <dt class="sr-only">{{ $label }}</dt>
                            <dd class="font-display text-3xl font-bold">{{ $counts[$key] }}</dd>
                            <dd class="text-sm text-ink-muted">{{ $label }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="relative">
                <div class="absolute -right-10 -top-10 h-72 w-72 rounded-full bg-saffron/30 blur-3xl" aria-hidden="true"></div>
                <picture>
                    <source srcset="{{ asset('assets/images/home/hero/hero.webp') }}" type="image/webp">
                    <img src="{{ asset('assets/images/home/hero/hero.png') }}" alt="Indonesian dishes and grocery products"
                         width="1200" height="960" class="relative aspect-[5/4] w-full rounded-[2.5rem] object-cover shadow-card" fetchpriority="high">
                </picture>
                <div class="absolute -bottom-6 left-6 flex items-center gap-4 rounded-2xl bg-white px-5 py-3 shadow-card">
                    <span class="text-xs font-medium text-ink-muted">Supported by</span>
                    <img src="{{ asset('assets/images/logo/Logo-ICAV.png') }}" alt="Indonesian Culinary Association of Victoria" class="h-8 w-auto">
                    <img src="{{ asset('assets/images/logo/Logo-Atdag-Canberra.png') }}" alt="Indonesian Trade Attaché Canberra" class="h-8 w-auto">
                </div>
            </div>
        </div>
    </section>

    {{-- Browse by kind --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8" aria-labelledby="browse-title">
        <h2 id="browse-title" class="sr-only">Browse</h2>
        <div class="grid gap-5 md:grid-cols-3">
            @foreach ([
                ['Restaurants', 'Rendang, satay, nasi goreng and more.', route('tokorestoran', ['type' => 'restaurant']), 'fa-utensils'],
                ['Grocery shops', 'Indomie, sambal, snacks and spices.', route('tokorestoran', ['type' => 'shop']), 'fa-basket-shopping'],
                ['Order online', 'Pickup or delivery from local stores.', route('tokorestoran', ['orders_online' => 1]), 'fa-bag-shopping'],
            ] as [$title, $text, $url, $icon])
                <a href="{{ $url }}" class="card group flex items-center gap-5 p-6 transition hover:-translate-y-0.5">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-50 text-xl text-brand-600 group-hover:bg-brand-500 group-hover:text-white">
                        <i class="fa-solid {{ $icon }}"></i>
                    </span>
                    <span>
                        <span class="block font-semibold">{{ $title }}</span>
                        <span class="block text-sm text-ink-muted">{{ $text }}</span>
                    </span>
                    <i class="fa-solid fa-arrow-right ml-auto text-ink-muted transition group-hover:translate-x-1 group-hover:text-brand-500"></i>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Featured places --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-labelledby="featured-title">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Discover</p>
                <h2 id="featured-title" class="mt-2 text-3xl font-bold sm:text-4xl">Places to try</h2>
            </div>
            <a href="{{ route('tokorestoran') }}" class="hidden text-sm font-semibold text-brand-600 hover:underline sm:block">See all places <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($featured as $business)
                <x-business-card :business="$business" />
            @endforeach
        </div>
    </section>

    {{-- Near me: a clustered map of every place when a Maps key is set, otherwise a nearest-places list --}}
    @if (config('services.google_maps.key'))
        <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8" aria-labelledby="near-title"
                 x-data="businessMap({ key: @js(config('services.google_maps.key')), dataUrl: @js(route('api.map-businesses')) })">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-xl">
                    <p class="eyebrow">Near you</p>
                    <h2 id="near-title" class="mt-2 text-3xl font-bold">What's close by?</h2>
                    <p class="mt-3 text-ink-soft">Every Indonesian place on Taste of Indonesia. Zoom in on a circle to see the places in it, or share your location to see what's near you. It's only used for this search.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" class="btn-primary" @click="locate()" :disabled="status !== 'ready' || locating">
                        <i class="fa-solid fa-location-crosshairs"></i><span x-text="locating ? 'Locating…' : (located ? 'Update my location' : 'Use my location')"></span>
                    </button>
                    <label class="flex items-center gap-2 text-sm text-ink-soft">within
                        <select x-model.number="radius" @change="applyRadius()" class="input w-auto rounded-full py-1.5">
                            <option value="5">5 km</option><option value="10">10 km</option><option value="25">25 km</option><option value="50">50 km</option>
                        </select>
                    </label>
                    <button type="button" x-cloak x-show="located" class="btn-ghost text-sm" @click="showAll()">Show all places</button>
                </div>
            </div>
            <p x-cloak x-show="error" x-text="error" class="mt-4 text-sm text-red-700"></p>

            <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="relative h-[26rem] overflow-hidden rounded-3xl bg-sand shadow-card lg:col-span-2 lg:h-[34rem]">
                    <div x-ref="map" class="h-full w-full" role="region" aria-label="Map of Indonesian places"></div>
                    <div x-show="status !== 'ready'" class="absolute inset-0 grid place-items-center text-center text-sm text-ink-muted">
                        <span x-show="status !== 'error'"><i class="fa-solid fa-map-location-dot mb-3 block text-4xl text-ink/15"></i>Loading the map…</span>
                        <span x-cloak x-show="status === 'error'">The map couldn't load. <a href="{{ route('tokorestoran') }}" class="font-medium text-brand-600">Browse all places</a> instead.</span>
                    </div>
                </div>

                <div class="card flex max-h-[26rem] flex-col overflow-hidden lg:max-h-[34rem]" aria-live="polite">
                    <div class="border-b border-ink/5 px-5 py-4">
                        <p class="font-semibold" x-text="status === 'ready' ? visible.length + (visible.length === 1 ? ' place' : ' places') + ' in this area' : 'Places in this area'"></p>
                        <p class="text-xs text-ink-muted" x-text="located ? 'Nearest first' : 'Move or zoom the map to explore'"></p>
                    </div>
                    <ul class="flex-1 divide-y divide-ink/5 overflow-y-auto">
                        <template x-for="place in visible" :key="place.id">
                            <li>
                                <button type="button" class="flex w-full items-center gap-3 px-5 py-3 text-left hover:bg-sand" @click="open(place.id)">
                                    <img x-show="place.image" :src="place.image" alt="" class="h-11 w-11 shrink-0 rounded-xl bg-sand object-cover" loading="lazy" x-on:error="$el.style.visibility = 'hidden'">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium" x-text="place.name"></span>
                                        <span class="block truncate text-xs text-ink-muted" x-text="[place.km !== undefined ? place.km.toFixed(1) + ' km' : null, place.type, place.city].filter(Boolean).join(' · ')"></span>
                                    </span>
                                    <span x-show="place.rating" class="shrink-0 text-xs"><i class="fa-solid fa-star text-saffron"></i> <span x-text="place.rating"></span></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                    <p x-cloak x-show="status === 'ready' && visible.length === 0" class="px-5 py-8 text-center text-sm text-ink-muted">No places in this part of the map. Zoom out to see more.</p>
                </div>
            </div>
        </section>
    @else
    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8" x-data="nearMe" aria-labelledby="near-title">
        <div class="card grid gap-8 p-8 lg:grid-cols-5 lg:p-10">
            <div class="lg:col-span-2">
                <p class="eyebrow">Near you</p>
                <h2 id="near-title" class="mt-2 text-3xl font-bold">What's close by?</h2>
                <p class="mt-3 text-ink-soft">Share your location to see the nearest Indonesian places. It's only used for this search.</p>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <button type="button" class="btn-primary" @click="locate()" :disabled="status === 'loading'">
                        <i class="fa-solid fa-location-crosshairs"></i><span x-text="status === 'loading' ? 'Locating…' : 'Use my location'"></span>
                    </button>
                    <label class="flex items-center gap-2 text-sm text-ink-soft">within
                        <select x-model.number="radius" @change="results.length && search()" class="input w-auto rounded-full py-1.5">
                            <option value="5">5 km</option><option value="10">10 km</option><option value="25">25 km</option><option value="50">50 km</option>
                        </select>
                    </label>
                </div>
                <p x-cloak x-show="error" x-text="error" class="mt-4 text-sm text-red-700"></p>
            </div>
            <div class="lg:col-span-3" aria-live="polite">
                <template x-if="status === 'idle'">
                    <div class="grid h-full place-items-center rounded-2xl bg-sand p-10 text-center text-sm text-ink-muted">
                        <span><i class="fa-solid fa-map-location-dot mb-3 block text-4xl text-ink/15"></i>Results appear here.</span>
                    </div>
                </template>
                <template x-if="status === 'done' && results.length === 0">
                    <p class="rounded-2xl bg-sand p-10 text-center text-sm text-ink-muted">Nothing within <span x-text="radius"></span> km yet. Try a larger distance or <a href="{{ route('tokorestoran') }}" class="font-medium text-brand-600">browse all places</a>.</p>
                </template>
                <ul class="divide-y divide-ink/5">
                    <template x-for="place in results" :key="place.url">
                        <li>
                            <a :href="place.url" class="flex items-center gap-4 rounded-xl px-2 py-3 hover:bg-sand">
                                <span class="w-16 shrink-0 text-right font-semibold" x-text="place.distance_km + ' km'"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium" x-text="place.name"></span>
                                    <span class="block text-sm text-ink-muted" x-text="[place.type, place.city].filter(Boolean).join(' · ')"></span>
                                </span>
                                <span x-show="place.rating" class="text-sm"><i class="fa-solid fa-star text-saffron"></i> <span x-text="place.rating"></span></span>
                                <span x-show="place.takes_online_orders" class="badge bg-brand-50 text-brand-700">Order online</span>
                            </a>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </section>

    @endif

    {{-- About --}}
    <section id="about" class="bg-white">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:px-8">
            <picture>
                <source srcset="{{ asset('assets/images/home/about-us/images.webp') }}" type="image/webp">
                <img src="{{ asset('assets/images/home/about-us/images.png') }}" alt="" class="w-full rounded-[2rem] object-cover" loading="lazy">
            </picture>
            <div>
                <p class="eyebrow">About us</p>
                <h2 class="mt-2 text-3xl font-bold sm:text-4xl">What is <span class="text-brand-500">Taste</span> of Indonesia?</h2>
                <p class="mt-5 leading-relaxed text-ink-soft">Taste of Indonesia is your one-stop guide to authentic Indonesian culture in Australia — from food and beverages to unique products and specialty shops.</p>
                <p class="mt-4 leading-relaxed text-ink-soft">We connect you with Indonesian restaurants, cafés, grocery stores, and online shops offering traditional dishes, snacks, and handmade goods. You'll also find reviews, recommendations, and shopping tips to make it easy to experience Indonesia's rich flavors and products wherever you are.</p>
                <ul class="mt-6 flex flex-wrap gap-2">
                    @foreach (['Authentic', 'Halal options', 'Traditional recipes', 'Local businesses'] as $value)
                        <li class="badge bg-brand-50 text-brand-700 !px-3 !py-1"><i class="fa-solid fa-check"></i>{{ $value }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Events --}}
    <section id="calendar" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8" aria-labelledby="events-title">
        <p class="eyebrow">Calendar</p>
        <h2 id="events-title" class="mt-2 text-3xl font-bold sm:text-4xl">Upcoming events</h2>
        @if ($events->isEmpty())
            <p class="card mt-8 p-8 text-center text-ink-muted">No upcoming events right now — check back soon.</p>
        @else
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach ($events as $event)
                    <a href="{{ route('events.show', $event->slug) }}" class="card group overflow-hidden">
                        <div class="relative aspect-[16/9] bg-brand-100">
                            <img src="{{ asset('storage/'.$event->image_events) }}" alt="" class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.remove()">
                            <span class="absolute left-4 top-4 rounded-xl bg-white px-3 py-1.5 text-center shadow">
                                <span class="block text-xs font-semibold uppercase text-brand-600">{{ $event->start_time?->format('M') }}</span>
                                <span class="block font-display text-2xl font-bold leading-none">{{ $event->start_time?->format('j') }}</span>
                            </span>
                        </div>
                        <div class="p-5">
                            <h3 class="font-sans text-lg font-semibold group-hover:text-brand-600">{{ $event->title }}</h3>
                            <p class="mt-1 text-sm text-ink-muted"><i class="fa-solid fa-location-dot mr-1"></i>{{ $event->place_name }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- News --}}
    @if ($news->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-labelledby="news-title">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">News</p>
                    <h2 id="news-title" class="mt-2 text-3xl font-bold sm:text-4xl">Latest stories</h2>
                </div>
                <a href="{{ route('news.index') }}" class="text-sm font-semibold text-brand-600 hover:underline">All news <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach ($news as $item)
                    <a href="{{ route('news.show', $item->slug) }}" class="card group overflow-hidden">
                        <div class="relative aspect-[16/9] bg-sand">
                            <img src="{{ asset('storage/'.$item->image_news) }}" alt="" class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.remove()">
                        </div>
                        <div class="p-5">
                            <p class="text-xs text-ink-muted">{{ $item->date_published?->format('j M Y') }} · {{ $item->time_read }} min read</p>
                            <h3 class="mt-2 font-sans text-lg font-semibold group-hover:text-brand-600">{{ $item->title }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Gallery --}}
    @if ($galleries->isNotEmpty())
        <section id="gallery" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8" aria-labelledby="gallery-title">
            <p class="eyebrow">Gallery</p>
            <h2 id="gallery-title" class="mt-2 text-3xl font-bold sm:text-4xl">From our community</h2>
            <ul class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ($galleries as $photo)
                    <li class="aspect-square overflow-hidden rounded-2xl bg-sand">
                        <img src="{{ asset('storage/'.$photo->image) }}" alt="{{ $photo->title }}" class="h-full w-full object-cover" loading="lazy" onerror="this.remove()">
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- FAQ --}}
    @if ($faqs->isNotEmpty())
        <section id="qna" class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8" aria-labelledby="faq-title">
            <p class="eyebrow text-center">FAQ</p>
            <h2 id="faq-title" class="mt-2 text-center text-3xl font-bold sm:text-4xl">Frequently asked questions</h2>
            <div class="mt-8 space-y-3">
                @foreach ($faqs as $faq)
                    <details class="card group p-5 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex cursor-pointer items-center justify-between gap-4 font-semibold">
                            {{ $faq->question }}
                            <i class="fa-solid fa-plus text-brand-500 transition group-open:rotate-45"></i>
                        </summary>
                        <p class="mt-3 whitespace-pre-line leading-relaxed text-ink-soft">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Contact --}}
    <section id="contact" class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
        <div class="card flex flex-col items-start justify-between gap-6 bg-brand-500 p-8 text-white md:flex-row md:items-center lg:p-10">
            <div>
                <h2 class="text-3xl font-bold">Questions or feedback?</h2>
                <p class="mt-2 text-white/85">Reach the team at the Indonesian Trade Attaché in Canberra.</p>
            </div>
            <ul class="flex gap-3" aria-label="Social media">
                @foreach ([
                    ['Facebook', 'https://web.facebook.com/TradeAttache', 'fa-facebook-f'],
                    ['Instagram', 'https://www.instagram.com/atdag_canberra/', 'fa-instagram'],
                    ['YouTube', 'https://www.youtube.com/@atdag_canberra', 'fa-youtube'],
                    ['TikTok', 'https://www.tiktok.com/@atdag_canberra', 'fa-tiktok'],
                ] as [$name, $url, $icon])
                    <li>
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="grid h-12 w-12 place-items-center rounded-full bg-white/15 text-lg hover:bg-white hover:text-brand-600" aria-label="{{ $name }}">
                            <i class="fa-brands {{ $icon }}"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('nearMe', () => ({
                    status: 'idle',
                    radius: 25,
                    results: [],
                    error: null,
                    coords: null,

                    locate() {
                        if (!navigator.geolocation) {
                            this.error = 'Your browser can\'t share a location.';
                            return;
                        }
                        this.status = 'loading';
                        this.error = null;
                        navigator.geolocation.getCurrentPosition(
                            (position) => { this.coords = position.coords; this.search(); },
                            () => { this.status = 'idle'; this.error = 'Location access was denied. You can still browse all places.'; },
                            { timeout: 10000 },
                        );
                    },

                    async search() {
                        if (!this.coords) return;
                        this.status = 'loading';
                        try {
                            const { data } = await window.axios.get('/api/nearby-businesses', {
                                params: { lat: this.coords.latitude, lng: this.coords.longitude, radius: this.radius },
                            });
                            this.results = data;
                            this.status = 'done';
                        } catch {
                            this.status = 'idle';
                            this.error = 'Something went wrong. Please try again.';
                        }
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.public>
