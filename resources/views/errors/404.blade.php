<x-layouts.public title="Page not found">
    <section class="mx-auto max-w-xl px-4 py-24 text-center">
        <p class="font-display text-7xl font-bold text-brand-500">404</p>
        <h1 class="mt-4 text-4xl font-bold">We couldn't find that page</h1>
        <p class="mt-3 text-ink-muted">The link may be old, or the store may have moved. Try the directory instead.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('tokorestoran') }}" class="btn-primary"><i class="fa-solid fa-utensils"></i>Explore stores</a>
            <a href="{{ route('home') }}" class="btn-secondary">Back to home</a>
        </div>
    </section>
</x-layouts.public>
