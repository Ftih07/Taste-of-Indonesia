@php
    $directions = $business->latitude
        ? 'https://www.google.com/maps/dir/?api=1&destination='.$business->latitude.','.$business->longitude
        : ($business->location ?: ($business->address ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($business->address) : null));
@endphp

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-5 lg:px-8">
        <div class="md:col-span-2">
            {{-- Placeholder sits underneath; the photo covers it and removes itself if the file is missing. --}}
            <div class="relative grid aspect-[4/3] w-full place-items-center overflow-hidden rounded-3xl bg-gradient-to-br from-brand-100 to-saffron/40">
                <span class="font-display text-6xl font-bold text-brand-600">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($business->name, 0, 1)) }}</span>
                @if ($coverUrl)
                    <img src="{{ $coverUrl }}" alt="{{ $business->name }}" class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
                @endif
            </div>
        </div>

        <div class="flex flex-col justify-center md:col-span-3">
            <p class="eyebrow">{{ $business->type?->title ?? 'Indonesian food' }}@if ($business->city) · {{ $business->city }}@endif</p>
            <h1 class="mt-2 text-4xl font-bold leading-tight sm:text-5xl">{{ $business->name }}</h1>

            <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
                @if ($ratingCount > 0)
                    <a href="#reviews" class="flex items-center gap-1.5 font-semibold">
                        <i class="fa-solid fa-star text-saffron"></i>{{ number_format($ratingAverage, 1) }}
                        <span class="font-normal text-ink-muted">({{ $ratingCount }} {{ \Illuminate\Support\Str::plural('review', $ratingCount) }})</span>
                    </a>
                @endif

                @if ($business->is_open)
                    <span class="badge bg-emerald-50 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Open now</span>
                @else
                    <span class="badge bg-ink/5 text-ink-soft"><span class="h-1.5 w-1.5 rounded-full bg-ink-muted"></span>Closed now</span>
                @endif

                @if ($ordering['available'])
                    <span class="badge bg-brand-50 text-brand-700"><i class="fa-solid fa-bag-shopping"></i>Order online
                        · {{ collect([$business->supports_pickup ? 'pickup' : null, $business->supports_delivery ? 'delivery' : null])->filter()->implode(' & ') }}</span>
                @endif
            </div>

            @if ($business->address)
                <p class="mt-4 flex items-start gap-2 text-ink-soft"><i class="fa-solid fa-location-dot mt-1 text-brand-500"></i>{{ $business->address }}</p>
            @endif

            @if ($business->food_categories->isNotEmpty())
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($business->food_categories as $category)
                        <li class="badge bg-sand text-ink-soft">{{ $category->title }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="#menu" class="btn-primary" x-data @click.prevent="$dispatch('show-store-tab', 'menu')"><i class="fa-solid fa-utensils"></i>{{ $ordering['available'] ? 'Order from the menu' : 'See the menu' }}</a>
                @if ($directions)
                    <a href="{{ $directions }}" target="_blank" rel="noopener" class="btn-secondary"><i class="fa-solid fa-diamond-turn-right"></i>Directions</a>
                @endif
            </div>

            @unless ($ordering['available'])
                <p class="mt-6 flex items-start gap-2 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                    <i class="fa-solid fa-circle-info mt-0.5"></i>{{ $ordering['message'] }}
                </p>
            @endunless
        </div>
    </div>
</section>
