@php
    $labels = [
        'verified' => ['Verified purchase', 'bg-emerald-50 text-emerald-700', 'fa-circle-check'],
        'google' => ['Google review', 'bg-sky-50 text-sky-700', 'fa-google fa-brands'],
        'community' => ['Community review', 'bg-ink/5 text-ink-soft', 'fa-user'],
    ];
@endphp

<div class="grid gap-8 lg:grid-cols-3">
    <aside class="card h-fit p-6">
        @if ($ratingCount > 0)
            <p class="font-display text-5xl font-bold">{{ number_format($ratingAverage, 1) }}</p>
            <p class="mt-1 text-sm text-ink-muted">from {{ $ratingCount }} {{ \Illuminate\Support\Str::plural('review', $ratingCount) }}</p>
            <ul class="mt-6 space-y-2 text-sm">
                @for ($stars = 5; $stars >= 1; $stars--)
                    @php $count = (int) ($ratings[$stars] ?? 0); @endphp
                    <li>
                        <a href="?rating={{ $stars }}#reviews" class="flex items-center gap-3 rounded-lg px-1 hover:bg-sand {{ request('rating') == $stars ? 'font-semibold' : '' }}">
                            <span class="w-8">{{ $stars }} <i class="fa-solid fa-star text-xs text-saffron"></i></span>
                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-sand"><span class="block h-full bg-saffron" style="width: {{ $count / $ratingCount * 100 }}%"></span></span>
                            <span class="w-6 text-right text-ink-muted">{{ $count }}</span>
                        </a>
                    </li>
                @endfor
            </ul>
            @if (request('rating'))
                <a href="?#reviews" class="mt-4 inline-block text-sm font-medium text-brand-600 hover:underline">Show all reviews</a>
            @endif
        @else
            <p class="font-semibold">No reviews yet</p>
        @endif
        <p class="mt-6 text-xs leading-relaxed text-ink-muted">
            Reviews are written by customers after an order is delivered. Ordered here? Review it from
            <a href="{{ route('orders.index') }}" class="font-medium text-brand-600 hover:underline">My orders</a>.
        </p>
    </aside>

    <div class="lg:col-span-2">
        @forelse ($reviews as $review)
            @php [$label, $style, $icon] = $labels[$review->source]; @endphp
            <article class="border-b border-ink/5 py-6 first:pt-0">
                <header class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <img src="{{ $review->photo_url }}" alt="" class="h-9 w-9 rounded-full bg-sand object-cover" loading="lazy">
                    <p class="font-semibold">{{ $review->name }}</p>
                    <span class="badge {{ $style }}"><i class="fa-solid {{ $icon }}"></i>{{ $label }}</span>
                    <span class="ml-auto text-sm" aria-label="{{ $review->rating }} out of 5 stars">
                        @for ($i = 1; $i <= 5; $i++)<i class="fa-solid fa-star {{ $i <= $review->rating ? 'text-saffron' : 'text-ink/10' }}"></i>@endfor
                    </span>
                </header>
                <p class="mt-3 whitespace-pre-line leading-relaxed text-ink-soft">{{ $review->description }}</p>

                @if ($review->images->isNotEmpty())
                    <ul class="mt-3 flex gap-2">
                        @foreach ($review->images as $image)
                            <li><img src="{{ asset('storage/'.$image->image_path) }}" alt="Photo from {{ $review->name }}" class="h-20 w-20 rounded-xl object-cover" loading="lazy"></li>
                        @endforeach
                    </ul>
                @endif

                <p class="mt-2 text-xs text-ink-muted">{{ $review->created_at?->diffForHumans() }}</p>

                @if ($review->reply)
                    <div class="mt-4 rounded-2xl bg-sand px-4 py-3 text-sm">
                        <p class="font-semibold">Reply from {{ $business->name }}</p>
                        <p class="mt-1 text-ink-soft">{{ $review->reply }}</p>
                    </div>
                @endif
            </article>
        @empty
            <p class="text-ink-muted">{{ request('rating') ? 'No reviews with this rating.' : 'Be the first to order and leave a review.' }}</p>
        @endforelse
    </div>
</div>
