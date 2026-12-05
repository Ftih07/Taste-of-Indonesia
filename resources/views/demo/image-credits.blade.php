@php
    $sections = ['products' => 'Menu photos', 'covers' => 'Store covers', 'content' => 'News and events'];
    $licences = [
        'by' => 'CC BY',
        'by-sa' => 'CC BY-SA',
        'pdm' => 'Public Domain Mark',
        'cc0' => 'CC0',
    ];
    $licenceUrl = fn (array $photo) => match ($photo['license']) {
        'pdm' => 'https://creativecommons.org/publicdomain/mark/1.0/',
        'cc0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
        default => "https://creativecommons.org/licenses/{$photo['license']}/{$photo['license_version']}/",
    };
@endphp
<x-layouts.public title="Image credits" description="Authors and licences of the photos used on this demo site.">
    <section class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:py-16">
        <h1 class="text-4xl font-bold sm:text-5xl">Image credits</h1>
        <p class="mt-4 max-w-3xl text-ink-muted">
            This is a demo site. The stores, people and reviews are made up, and the photos are by the photographers below,
            used under Creative Commons licences or the Public Domain Mark. They were found through
            <a href="https://openverse.org" class="font-medium text-brand-700 underline" rel="noopener">Openverse</a>,
            and cropped and resized for this site. Licences ending in SA apply to the edited versions too.
            The photos don't show the businesses they appear next to.
        </p>

        @foreach ($sections as $folder => $heading)
            @php($photos = collect($credits)->filter(fn ($photo, $path) => str_starts_with($path, "$folder/")))
            @continue($photos->isEmpty())

            <h2 class="mt-12 text-2xl font-bold">{{ $heading }}</h2>
            <ul class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($photos as $path => $photo)
                    <li class="card flex gap-4 p-4">
                        <img src="{{ asset('storage/demo/'.$path) }}" alt="" loading="lazy"
                             class="h-16 w-16 shrink-0 rounded-xl bg-sand object-cover" x-on:error="$el.style.visibility = 'hidden'">
                        <div class="min-w-0 text-sm">
                            <a href="{{ $photo['landing'] }}" class="line-clamp-2 font-medium text-ink hover:underline" rel="noopener">{{ $photo['title'] ?: 'Untitled' }}</a>
                            <p class="mt-1 text-ink-muted">
                                by
                                @if ($photo['creator_url'] ?? null)
                                    <a href="{{ $photo['creator_url'] }}" class="underline" rel="noopener">{{ $photo['creator'] ?: 'unknown' }}</a>
                                @else
                                    {{ $photo['creator'] ?: 'unknown' }}
                                @endif
                                ·
                                <a href="{{ $licenceUrl($photo) }}" class="underline" rel="noopener license">{{ $licences[$photo['license']] ?? strtoupper($photo['license']) }} {{ $photo['license'] === 'pdm' ? '' : $photo['license_version'] }}</a>
                                · {{ ucfirst($photo['source']) }}
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </section>
</x-layouts.public>
