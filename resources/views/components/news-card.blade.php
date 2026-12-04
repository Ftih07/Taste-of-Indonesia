@props(['article'])

<a href="{{ route('news.show', $article->slug) }}" class="card group flex flex-col overflow-hidden">
    <div class="relative aspect-[16/9] bg-sand">
        <img src="{{ asset('storage/'.$article->image_news) }}" alt="" class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.remove()">
    </div>
    <div class="flex flex-1 flex-col p-5">
        <p class="text-xs text-ink-muted">{{ $article->date_published?->format('j M Y') }} · {{ $article->time_read }} min read</p>
        <h3 class="mt-2 font-sans text-lg font-semibold group-hover:text-brand-600">{{ $article->title }}</h3>
        <p class="mt-2 line-clamp-2 text-sm text-ink-muted">{{ \Illuminate\Support\Str::limit(strip_tags($article->desc), 140) }}</p>
    </div>
</a>
