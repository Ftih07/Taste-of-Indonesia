@php
    $image = $article->image_news ? asset('storage/'.$article->image_news) : null;
    $summary = \Illuminate\Support\Str::limit(strip_tags($article->desc), 160);
@endphp

<x-layouts.public :title="$article->title" :description="$summary" :image="$image">
    <x-slot:head>
        <meta name="keywords" content="{{ $article->meta_keywords }}">
        <script type="application/ld+json">
            {!! json_encode(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'headline' => $article->title,
                'image' => $image,
                'datePublished' => $article->date_published?->toIso8601String(),
                'dateModified' => $article->updated_at?->toIso8601String(),
                'author' => $article->writer ? ['@type' => 'Person', 'name' => $article->writer] : null,
                'publisher' => ['@type' => 'Organization', 'name' => 'Taste of Indonesia'],
            ]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
        </script>
    </x-slot:head>

    <article class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <a href="{{ route('news.index') }}" class="text-sm font-medium text-brand-600 hover:underline"><i class="fa-solid fa-arrow-left"></i> All news</a>
        <h1 class="mt-6 text-4xl font-bold leading-tight sm:text-5xl">{{ $article->title }}</h1>
        <p class="mt-4 text-sm text-ink-muted">
            @if ($article->writer) By {{ $article->writer }} · @endif
            @if ($article->date_published) {{ $article->published_display }} · @endif
            {{ $article->time_read }} min read
        </p>

        @if ($image)
            <div class="mt-8 aspect-[16/9] overflow-hidden rounded-3xl bg-sand">
                <img src="{{ $image }}" alt="" class="h-full w-full object-cover" onerror="this.remove()">
            </div>
        @endif

        <div class="rich-text mt-10 text-lg">
            {!! \App\Support\RichText::clean($article->desc) !!}
        </div>
    </article>

    @if ($more->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-labelledby="more-news">
            <h2 id="more-news" class="text-2xl font-bold">More stories</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($more as $other)
                    <x-news-card :article="$other" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
