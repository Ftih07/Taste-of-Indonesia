{{-- Official partner logos. Two are hosted by the partners themselves; hide them if their URL stops working. --}}
<div class="{{ $class ?? '' }}">
    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-ink-muted">Official partners</p>
    <div class="mt-4 flex flex-wrap items-center justify-center gap-8">
        @foreach ([
            ['https://framerusercontent.com/images/fGCgpHRiychMw8xfk26Tri4H0w.png', 'Katalis'],
            ['https://cdn-az.allevents.in/events4/banners/7c40abc0bbe380f162da8a9afd2fb72e2ae150b0610da261abfaab51667528be-rimg-w400-h400-gmir.png?v=1681264687', 'KBRI Canberra'],
            [asset('assets/images/logo/Logo-Atdag-Canberra.png'), 'Atdag Canberra'],
        ] as [$src, $alt])
            <img src="{{ $src }}" alt="{{ $alt }}" class="h-12 w-auto object-contain" loading="lazy" onerror="this.remove()">
        @endforeach
    </div>
</div>
