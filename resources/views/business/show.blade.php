@php
    $cover = $business->galleries->first()?->image ?? $business->logo;
    $coverUrl = $cover ? asset('storage/'.$cover) : null;
    $description = $business->description ?: "{$business->name} — Indonesian ".strtolower($business->type?->title ?? 'food')." in {$business->city}.";
    $tabs = [
        'menu' => ['Menu', $menu->count()],
        'info' => ['Info', null],
        'reviews' => ['Reviews', $ratingCount],
    ];
@endphp

<x-layouts.public :title="$business->name" :description="$description" :image="$coverUrl">
    <x-slot:head>
        <meta name="keywords" content="{{ $business->meta_keywords }}">
        <script type="application/ld+json">
            {!! json_encode(array_filter([
                '@context' => 'https://schema.org',
                '@type' => $business->type?->title === 'Restaurant' ? 'Restaurant' : 'Store',
                'name' => $business->name,
                'description' => strip_tags($description),
                'image' => $coverUrl,
                'url' => route('business.show', $business->slug),
                'servesCuisine' => 'Indonesian',
                'address' => $business->address ? ['@type' => 'PostalAddress', 'streetAddress' => $business->address, 'addressLocality' => $business->city, 'addressCountry' => 'AU'] : null,
                'geo' => $business->latitude ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $business->latitude, 'longitude' => (float) $business->longitude] : null,
                'aggregateRating' => $ratingCount > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => round($ratingAverage, 1), 'reviewCount' => $ratingCount] : null,
            ]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
        </script>
        @unless ($business->is_published)
            <meta name="robots" content="noindex">
        @endunless
    </x-slot:head>

    @unless ($business->is_published)
        <div class="bg-saffron/20 px-4 py-3 text-center text-sm text-ink" role="status">
            <i class="fa-solid fa-eye-slash mr-1"></i>
            This store is hidden: only its owner and the admins can see this page, and it can't take orders.
        </div>
    @endunless

    @include('business.partials.hero')

    <div id="store-sections" class="scroll-mt-16"
         x-data="{ tab: ['menu', 'info', 'reviews'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'menu' }"
         @hashchange.window="if (['menu', 'info', 'reviews'].includes(location.hash.slice(1))) tab = location.hash.slice(1)"
         @show-store-tab.window="tab = $event.detail; history.replaceState(null, '', '#' + $event.detail); $el.scrollIntoView({ behavior: 'smooth' })">
        <div class="sticky top-16 z-30 border-b border-ink/5 bg-sand/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl gap-2 px-4 sm:px-6 lg:px-8" role="tablist" aria-label="Store sections">
                @foreach ($tabs as $key => [$label, $count])
                    <a href="#{{ $key }}" role="tab" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'"
                       class="-mb-px border-b-2 px-4 py-3 text-sm font-semibold transition"
                       :class="tab === '{{ $key }}' ? 'border-brand-500 text-ink' : 'border-transparent text-ink-muted hover:text-ink'">
                        {{ $label }}
                        @if ($count !== null)
                            <span class="ml-1 text-xs font-medium text-ink-muted">{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <section x-show="tab === 'menu'" role="tabpanel">
                @include('business.partials.menu')
            </section>
            <section x-cloak x-show="tab === 'info'" role="tabpanel">
                @include('business.partials.info')
            </section>
            <section x-cloak x-show="tab === 'reviews'" role="tabpanel">
                @include('business.partials.reviews')
            </section>
        </div>
    </div>

    @if ($otherBusinesses->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-labelledby="more-title">
            <h2 id="more-title" class="text-2xl font-bold">More {{ \Illuminate\Support\Str::plural(strtolower($business->type?->title ?? 'place')) }} to try</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($otherBusinesses as $other)
                    <x-business-card :business="$other" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
