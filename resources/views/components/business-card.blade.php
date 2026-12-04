@props(['business'])

@php
    $image = $business->logo ? asset('storage/'.$business->logo) : null;
    $orderable = $business->orders_status === 'approved';
@endphp

<a href="{{ route('business.show', $business->slug) }}" class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg">
    <div class="relative aspect-[16/10] bg-gradient-to-br from-brand-100 to-saffron/30">
        <span class="absolute inset-0 grid place-items-center font-display text-5xl font-bold text-brand-600/70">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($business->name, 0, 1)) }}</span>
        @if ($image)
            <img src="{{ $image }}" alt="" class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.remove()">
        @endif
        @if ($orderable)
            <span class="badge absolute left-3 top-3 bg-white/95 text-brand-700 shadow"><i class="fa-solid fa-bag-shopping"></i>Order online</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-5">
        <p class="eyebrow">{{ $business->type?->title ?? 'Indonesian food' }}</p>
        <h3 class="mt-1 font-sans text-lg font-semibold group-hover:text-brand-600">{{ $business->name }}</h3>
        @if ($business->address)
            <p class="mt-2 line-clamp-1 text-sm text-ink-muted"><i class="fa-solid fa-location-dot mr-1"></i>{{ $business->address }}</p>
        @endif
    </div>
</a>
