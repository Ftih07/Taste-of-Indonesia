@php
    $active = collect(request()->only(['keyword', 'type', 'category', 'city', 'orders_online']))->filter(fn ($value) => filled($value) && $value !== 'all');
    $heading = match (strtolower((string) request('type'))) {
        'restaurant' => 'Indonesian restaurants',
        'shop' => 'Indonesian grocery shops',
        default => 'Indonesian shops & restaurants',
    };
@endphp

<x-layouts.public :title="$heading.' in Australia'"
                  description="Find Indonesian restaurants and grocery shops across Australia, see their menus and reviews, and order online.">
    <section class="bg-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="eyebrow">Explore</p>
            <h1 class="mt-2 text-4xl font-bold sm:text-5xl">{{ $heading }}</h1>
            <p class="mt-3 max-w-2xl text-ink-soft">Browse menus and reviews, then order online from the places marked <span class="badge bg-brand-50 text-brand-700"><i class="fa-solid fa-bag-shopping"></i>Order online</span>.</p>

            <form method="GET" action="{{ route('tokorestoran') }}" class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" role="search">
                <label class="relative block lg:col-span-2">
                    <span class="sr-only">Search by name or city</span>
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-ink-muted"></i>
                    <input type="search" name="keyword" value="{{ request('keyword') }}" placeholder="Name or city" class="input rounded-full pl-10">
                </label>
                @foreach ([['type', 'All types', $types], ['category', 'All categories', $categories], ['city', 'All cities', $cities]] as [$name, $placeholder, $values])
                    <label>
                        <span class="sr-only">{{ $placeholder }}</span>
                        <select name="{{ $name }}" class="input rounded-full" onchange="this.form.submit()">
                            <option value="">{{ $placeholder }}</option>
                            @foreach ($values as $value)
                                <option value="{{ $value }}" @selected(strcasecmp((string) request($name), $value) === 0)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
                <div class="flex items-center gap-2">
                    <label class="flex flex-1 cursor-pointer items-center gap-2 whitespace-nowrap rounded-full bg-sand px-4 py-2.5 text-sm">
                        <input type="checkbox" name="orders_online" value="1" @checked(request()->boolean('orders_online')) onchange="this.form.submit()" class="rounded text-brand-500 focus:ring-brand-500">
                        Order online
                    </label>
                    <button type="submit" class="btn-primary !px-4" aria-label="Search"><i class="fa-solid fa-arrow-right"></i></button>
                </div>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" aria-live="polite">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-ink-muted">{{ $businesses->total() }} {{ \Illuminate\Support\Str::plural('place', $businesses->total()) }}</p>
            <div class="flex items-center gap-3 text-sm">
                @if ($active->isNotEmpty())
                    <a href="{{ route('tokorestoran') }}" class="font-medium text-brand-600 hover:underline">Clear filters</a>
                @endif
                <a href="{{ request()->fullUrlWithQuery(['sort' => request('sort') === 'rating' ? null : 'rating', 'page' => null]) }}"
                   class="badge {{ request('sort') === 'rating' ? 'bg-ink text-white' : 'bg-white text-ink-soft ring-1 ring-ink/10' }} !py-1.5">
                    <i class="fa-solid fa-star"></i>Top rated
                </a>
            </div>
        </div>

        @if ($businesses->isEmpty())
            <div class="card mt-6 p-10 text-center">
                <p class="font-semibold">Nothing found</p>
                <p class="mt-1 text-sm text-ink-muted">Try another city or category, or clear the filters.</p>
            </div>
        @else
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($businesses as $business)
                    <x-business-card :business="$business" />
                @endforeach
            </div>
            <div class="mt-10">{{ $businesses->links() }}</div>
        @endif
    </section>

    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="card flex flex-col items-start justify-between gap-6 bg-ink p-8 text-white sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-bold">Run an Indonesian food business?</h2>
                <p class="mt-1 text-white/70">List it for free, or claim it if it's already here, and start taking orders online.</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('business.claim') }}" class="btn border border-white/20 text-white hover:bg-white/10">Claim a listing</a>
                <a href="{{ route('business.register') }}" class="btn-primary">List your business</a>
            </div>
        </div>
    </section>
</x-layouts.public>
