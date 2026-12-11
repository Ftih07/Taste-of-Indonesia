{{-- Page title row for the dashboard and courier portal, with optional actions on the right. --}}
@props(['title', 'subtitle' => null, 'back' => null])

<div {{ $attributes->class(['mb-8 flex flex-wrap items-end justify-between gap-4']) }}>
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-2 text-sm font-medium text-ink-muted hover:text-ink">
                <i class="fa-solid fa-arrow-left"></i>Back
            </a>
        @endif
        <h1 class="text-3xl font-bold sm:text-4xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1.5 text-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
