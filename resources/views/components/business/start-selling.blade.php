{{-- Shared header for the register / claim pages, plus the status of a request under review. --}}
@props(['active', 'pendingBusiness' => null, 'pendingClaim' => null])

<div class="text-center">
    <p class="eyebrow">For businesses</p>
    <h1 class="mt-2 text-4xl font-bold sm:text-5xl">Sell on Taste of Indonesia</h1>
    <p class="mx-auto mt-3 max-w-xl text-ink-muted">
        List your restaurant or grocery shop, take online orders for pickup or delivery, and reach Indonesian food lovers across Australia.
    </p>
</div>

@if ($pendingBusiness || $pendingClaim)
    <div class="card mx-auto mt-10 max-w-xl p-8 text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-saffron/20 text-2xl text-amber-600"><i class="fa-solid fa-hourglass-half"></i></span>
        <h2 class="mt-5 text-2xl font-bold">We're reviewing your request</h2>
        <p class="mt-2 text-ink-muted">
            @if ($pendingBusiness)
                <span class="font-semibold text-ink">{{ $pendingBusiness->name }}</span> was submitted on {{ $pendingBusiness->created_at?->format('d M Y') }}.
            @else
                Your claim for <span class="font-semibold text-ink">{{ $pendingClaim->business->name ?? 'this business' }}</span> was sent on {{ $pendingClaim->created_at?->format('d M Y') }}.
            @endif
            Our team usually replies within 1–2 business days. You'll get a notification as soon as you can start selling.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('notifications.index') }}" class="btn-secondary"><i class="fa-regular fa-bell"></i>Notifications</a>
            <a href="{{ route('home') }}" class="btn-ghost">Back to home</a>
        </div>
    </div>
@else
    <nav class="mx-auto mt-8 flex w-fit rounded-full bg-white p-1 shadow-card" aria-label="How do you want to start?">
        @foreach ([['business.register', 'Register a new business', 'register'], ['business.claim', 'Claim an existing listing', 'claim']] as [$route, $label, $key])
            <a href="{{ route($route) }}" @class(['rounded-full px-5 py-2 text-sm font-semibold transition', 'bg-brand-500 text-white' => $active === $key, 'text-ink-soft hover:text-ink' => $active !== $key])
               @if ($active === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
@endif
