@php
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $today = now(config('marketplace.timezone'))->format('l');
    $hours = is_array($business->open_hours) ? array_filter($business->open_hours) : [];

    $contactLink = fn (array $contact) => match ($contact['type'] ?? null) {
        'email' => ['fa-envelope', 'mailto:'.$contact['details']],
        'wa' => ['fa-whatsapp fa-brands', 'https://wa.me/'.preg_replace('/\D/', '', (string) $contact['details'])],
        'telp' => ['fa-phone', 'tel:'.preg_replace('/[^\d+]/', '', (string) $contact['details'])],
        'telegram' => ['fa-telegram fa-brands', 'https://t.me/'.ltrim((string) $contact['details'], '@')],
        default => ['fa-circle-info', null],
    };
    $externalLinks = collect([...($business->order ?? []), ...($business->reserve ?? [])])->filter(fn ($link) => filled($link['link'] ?? null));
    $mapEmbed = is_string($business->iframe_url) && str_starts_with($business->iframe_url, 'https://') ? $business->iframe_url : null;
@endphp

<div class="grid gap-8 lg:grid-cols-3">
    <div class="space-y-8 lg:col-span-2">
        <section class="card p-6">
            <h2 class="text-xl font-bold">About</h2>
            <p class="mt-3 whitespace-pre-line leading-relaxed text-ink-soft">{{ $business->description ?: 'This business hasn\'t added a description yet.' }}</p>

            @if (! empty($business->services))
                <h3 class="mt-6 font-sans text-sm font-semibold">Services</h3>
                <ul class="mt-2 flex flex-wrap gap-2">
                    @foreach ($business->services as $service)
                        <li class="badge bg-sand text-ink-soft">{{ $service }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($mapEmbed || $business->address)
            <section class="card overflow-hidden">
                @if ($mapEmbed)
                    <iframe src="{{ $mapEmbed }}" title="Map of {{ $business->name }}" class="h-72 w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                @endif
                <p class="flex items-start gap-2 p-6 text-ink-soft"><i class="fa-solid fa-location-dot mt-1 text-brand-500"></i>{{ $business->address ?: 'Address not provided' }}</p>
            </section>
        @endif

        @if ($business->galleries->isNotEmpty())
            <section>
                <h2 class="text-xl font-bold">Gallery</h2>
                <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($business->galleries as $photo)
                        <li><img src="{{ asset('storage/'.$photo->image) }}" alt="{{ $photo->title ?: $business->name }}" class="aspect-square w-full rounded-2xl bg-sand object-cover" loading="lazy"></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <aside class="space-y-8">
        <section class="card p-6">
            <h2 class="text-xl font-bold">Opening hours</h2>
            @if ($hours === [])
                <p class="mt-3 text-sm text-ink-muted">Hours not provided — contact the business to check.</p>
            @else
                <dl class="mt-4 space-y-2 text-sm">
                    @foreach ($days as $day)
                        <div @class(['flex justify-between rounded-lg px-2 py-1', 'bg-brand-50 font-semibold text-ink' => $day === $today, 'text-ink-soft' => $day !== $today])>
                            <dt>{{ $day }}</dt>
                            <dd>{{ $hours[$day] ?? 'Closed' }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-3 text-xs text-ink-muted">Times are local ({{ config('marketplace.timezone') }}).</p>
            @endif
        </section>

        @if (! empty($business->contact) || ! empty($business->media_social))
            <section class="card p-6">
                <h2 class="text-xl font-bold">Contact</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($business->contact ?? [] as $contact)
                        @php [$icon, $href] = $contactLink($contact); @endphp
                        <li class="flex items-center gap-3">
                            <i class="fa-solid {{ $icon }} w-4 text-center text-brand-500"></i>
                            @if ($href)
                                <a href="{{ $href }}" class="text-ink-soft hover:text-ink" @if (str_starts_with($href, 'http')) target="_blank" rel="noopener" @endif>{{ $contact['details'] }}</a>
                            @else
                                <span class="text-ink-soft">{{ $contact['details'] ?? '' }}</span>
                            @endif
                        </li>
                    @endforeach
                    @foreach ($business->media_social ?? [] as $social)
                        @if (filled($social['link'] ?? null))
                            <li class="flex items-center gap-3">
                                <i class="fa-solid fa-at w-4 text-center text-brand-500"></i>
                                <a href="{{ $social['link'] }}" target="_blank" rel="noopener" class="text-ink-soft hover:text-ink">{{ $social['platform'] ?? $social['link'] }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($externalLinks->isNotEmpty())
            <section class="card p-6">
                <h2 class="text-xl font-bold">Also on</h2>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($externalLinks as $link)
                        <li>
                            <a href="{{ $link['link'] }}" target="_blank" rel="noopener" class="flex items-center justify-between rounded-xl px-3 py-2 ring-1 ring-ink/10 hover:bg-sand">
                                <span>{{ $link['name'] ?: $link['platform'] }}</span><i class="fa-solid fa-arrow-up-right-from-square text-xs text-ink-muted"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </aside>
</div>
