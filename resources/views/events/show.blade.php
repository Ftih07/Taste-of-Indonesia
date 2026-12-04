@php
    $image = $event->image_events ? asset('storage/'.$event->image_events) : null;
    $summary = \Illuminate\Support\Str::limit(strip_tags($event->desc), 160);
    $mapEmbed = is_string($event->iframe) && str_starts_with($event->iframe, 'https://') ? $event->iframe : null;
    $isPast = $event->end_time?->isPast();
    $contactIcon = fn (?string $type) => match ($type) {
        'phone' => ['fa-solid fa-phone', 'tel:'],
        'email' => ['fa-solid fa-envelope', 'mailto:'],
        'facebook' => ['fa-brands fa-facebook-f', ''],
        'instagram' => ['fa-brands fa-instagram', ''],
        default => ['fa-solid fa-globe', ''],
    };
@endphp

<x-layouts.public :title="$event->title" :description="$summary" :image="$image">
    <x-slot:head>
        <meta name="keywords" content="{{ $event->meta_keywords }}">
        <script type="application/ld+json">
            {!! json_encode(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Event',
                'name' => $event->title,
                'description' => $summary,
                'image' => $image,
                'startDate' => $event->start_time?->toIso8601String(),
                'endDate' => $event->end_time?->toIso8601String(),
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => ['@type' => 'Place', 'name' => $event->place_name, 'address' => $event->street_name],
            ]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
        </script>
    </x-slot:head>

    <section class="bg-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-5 lg:px-8">
            <div class="relative aspect-[4/3] overflow-hidden rounded-3xl bg-gradient-to-br from-brand-100 to-saffron/40 lg:col-span-2">
                @if ($image)
                    <img src="{{ $image }}" alt="" class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
                @endif
            </div>
            <div class="flex flex-col justify-center lg:col-span-3">
                <p class="eyebrow">{{ $event->type_events ?: 'Event' }}</p>
                <h1 class="mt-2 text-4xl font-bold leading-tight sm:text-5xl">{{ $event->title }}</h1>
                @if ($isPast)
                    <p class="mt-4"><span class="badge bg-ink/5 text-ink-soft">This event has ended</span></p>
                @endif
                <dl class="mt-6 space-y-3 text-ink-soft">
                    <div class="flex gap-3"><dt class="sr-only">When</dt><i class="fa-solid fa-calendar-day mt-1 w-4 text-brand-500"></i><dd>{{ $event->date_events }}</dd></div>
                    <div class="flex gap-3"><dt class="sr-only">Where</dt><i class="fa-solid fa-location-dot mt-1 w-4 text-brand-500"></i><dd>{{ $event->place_name }}@if ($event->street_name)<br><span class="text-sm text-ink-muted">{{ $event->street_name }}</span>@endif</dd></div>
                </dl>
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-3 lg:px-8">
        <article class="rich-text lg:col-span-2">
            {!! \App\Support\RichText::clean($event->desc) !!}
        </article>

        <aside class="space-y-6">
            @if (! empty($event->contact_organizer))
                <section class="card p-6">
                    <h2 class="text-xl font-bold">Organiser</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($event->contact_organizer as $contact)
                            @php [$icon, $prefix] = $contactIcon($contact['type'] ?? null); $value = (string) ($contact['value'] ?? ''); @endphp
                            <li class="flex items-center gap-3">
                                <i class="{{ $icon }} w-4 text-center text-brand-500"></i>
                                @if ($prefix !== '' || preg_match('#^https?://#i', $value))
                                    <a href="{{ $prefix.$value }}" class="break-all text-ink-soft hover:text-ink" @if ($prefix === '') target="_blank" rel="noopener" @endif>{{ $value }}</a>
                                @else
                                    <span class="break-all text-ink-soft">{{ $value }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($mapEmbed)
                <iframe src="{{ $mapEmbed }}" title="Map of {{ $event->place_name }}" class="h-64 w-full rounded-2xl border-0 shadow-card" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            @endif
        </aside>
    </div>

    @if ($upcoming->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-labelledby="more-events">
            <h2 id="more-events" class="text-2xl font-bold">More upcoming events</h2>
            <ul class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($upcoming as $other)
                    <li>
                        <a href="{{ route('events.show', $other->slug) }}" class="card flex items-center gap-4 p-5 hover:bg-white/80">
                            <span class="rounded-xl bg-brand-50 px-3 py-2 text-center">
                                <span class="block text-xs font-semibold uppercase text-brand-600">{{ $other->start_time?->format('M') }}</span>
                                <span class="block font-display text-2xl font-bold leading-none">{{ $other->start_time?->format('j') }}</span>
                            </span>
                            <span class="font-semibold">{{ $other->title }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.public>
