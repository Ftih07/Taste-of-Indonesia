<x-layouts.public title="News" description="News and stories about Indonesian food, businesses and events in Australia.">
    <section class="bg-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="eyebrow">News</p>
            <h1 class="mt-2 text-4xl font-bold sm:text-5xl">Stories from the community</h1>
            <p class="mt-3 max-w-2xl text-ink-soft">Updates on Indonesian food, local businesses and events across Australia.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($articles->isEmpty())
            <p class="card p-10 text-center text-ink-muted">No stories published yet.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    <x-news-card :article="$article" />
                @endforeach
            </div>
            <div class="mt-10">{{ $articles->links() }}</div>
        @endif
    </section>
</x-layouts.public>
