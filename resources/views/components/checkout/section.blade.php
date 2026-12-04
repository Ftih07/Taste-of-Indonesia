@props(['icon', 'title'])

{{-- A checkout section with the round orange icon used by the original design. --}}
<section {{ $attributes->class('space-y-4') }}>
    <h2 class="flex items-center gap-4 font-sans text-base font-bold">
        <span class="grid h-10 w-10 place-items-center rounded-full bg-gradient-to-br from-[#ff6b35] to-[#f7931e] text-white shadow-sm" aria-hidden="true">
            <i class="fa-solid {{ $icon }}"></i>
        </span>
        {{ $title }}
    </h2>
    {{ $slot }}
</section>
