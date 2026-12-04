@props(['step', 'title'])

<section {{ $attributes->class('card p-6') }}>
    <h2 class="mb-4 flex items-center gap-3 text-xl font-bold">
        <span class="grid h-8 w-8 place-items-center rounded-full bg-brand-50 font-sans text-sm font-semibold text-brand-600" aria-hidden="true">{{ $step }}</span>
        {{ $title }}
    </h2>
    {{ $slot }}
</section>
