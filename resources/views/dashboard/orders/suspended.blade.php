<x-layouts.dashboard title="Orders">
    <x-dashboard.header title="Orders" />

    <div class="card mx-auto max-w-2xl p-8 text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-saffron/20 text-2xl text-amber-600"><i class="fa-solid fa-pause"></i></span>
        <h2 class="mt-5 text-2xl font-bold">Online orders are paused for {{ $business->name }}</h2>
        <p class="mt-3 text-ink-muted">
            An administrator has paused online ordering for this store, so customers can't place new orders.
            Your listing, menu and reviews stay visible.
        </p>
        <p class="mt-2 text-ink-muted">Send us a message if you think this is a mistake or want to resume selling.</p>
        <a href="{{ route('chat.seller') }}" class="btn-primary mt-8"><i class="fa-regular fa-comments"></i>Message the Taste of Indonesia team</a>
    </div>
</x-layouts.dashboard>
