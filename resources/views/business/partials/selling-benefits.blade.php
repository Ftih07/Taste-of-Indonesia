<aside class="space-y-6 lg:sticky lg:top-24">
    <div class="card p-6">
        <h2 class="text-xl font-bold">Why join?</h2>
        <ul class="mt-4 space-y-4 text-sm">
            @foreach ([
                ['fa-bag-shopping', 'Online orders', 'Pickup or delivery, paid by card. You accept each order before the card is charged.'],
                ['fa-users', 'Reach more customers', 'Get found by people looking for Indonesian food near them.'],
                ['fa-chart-line', 'Insights', 'See your orders, revenue and reviews in one dashboard.'],
                ['fa-headset', 'Support', 'Chat with our team whenever you need help.'],
            ] as [$icon, $title, $text])
                <li class="flex gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-500"><i class="fa-solid {{ $icon }}"></i></span>
                    <span>
                        <span class="block font-semibold">{{ $title }}</span>
                        <span class="block text-ink-muted">{{ $text }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="card p-6 text-sm">
        <h2 class="text-lg font-bold">How it works</h2>
        <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-ink-soft">
            <li>Register your business or claim an existing listing.</li>
            <li>We verify it (1–2 business days).</li>
            <li>Add your menu and pickup or delivery settings.</li>
            <li>Start taking orders.</li>
        </ol>
    </div>
</aside>
