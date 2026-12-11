<x-layouts.dashboard title="Reviews">
    @php
        $labels = [
            'verified' => ['Verified purchase', 'bg-emerald-50 text-emerald-700', 'fa-solid fa-circle-check'],
            'google' => ['Google review', 'bg-sky-50 text-sky-700', 'fa-brands fa-google'],
            'community' => ['Community review', 'bg-ink/5 text-ink-soft', 'fa-solid fa-user'],
        ];
        $total = $ratings->sum();
        $average = $total > 0 ? $ratings->map(fn ($count, $rating) => $count * $rating)->sum() / $total : null;
    @endphp

    <x-dashboard.header title="Reviews" subtitle="What customers say about {{ $business->name }}. Replies show under the review on your store page." />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[18rem_minmax(0,1fr)] lg:items-start">
        <aside class="card p-6 lg:sticky lg:top-8">
            @if ($average)
                <p class="font-display text-5xl font-bold">{{ number_format($average, 1) }}</p>
                <p class="mt-1 text-saffron">
                    @for ($i = 1; $i <= 5; $i++)<i class="fa-{{ $i <= round($average) ? 'solid' : 'regular' }} fa-star"></i>@endfor
                </p>
                <p class="mt-1 text-sm text-ink-muted">{{ $total }} {{ Str::plural('review', $total) }}</p>
                <ul class="mt-5 space-y-1.5 text-sm">
                    @for ($star = 5; $star >= 1; $star--)
                        <li class="flex items-center gap-2">
                            <span class="w-3 text-ink-muted">{{ $star }}</span>
                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-sand"><span class="block h-full rounded-full bg-saffron" style="width: {{ ($ratings[$star] ?? 0) / $total * 100 }}%"></span></span>
                            <span class="w-6 text-right text-xs text-ink-muted">{{ $ratings[$star] ?? 0 }}</span>
                        </li>
                    @endfor
                </ul>
            @else
                <p class="text-sm text-ink-muted">No reviews yet. Customers can review an order once it's delivered.</p>
            @endif
        </aside>

        <div>
            <nav class="mb-4 flex w-fit gap-1 rounded-full bg-white p-1 shadow-card" aria-label="Filter reviews">
                @foreach ([[null, 'All', $total], ['unanswered', 'Needs a reply', $unansweredCount]] as [$value, $label, $count])
                    @php $active = $unanswered === ($value !== null); @endphp
                    <a href="{{ route('dashboard.testimonial', array_filter(['filter' => $value])) }}"
                       @class(['flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink text-white' => $active, 'text-ink-soft hover:text-ink' => ! $active])
                       @if ($active) aria-current="page" @endif>
                        {{ $label }} <span class="text-xs opacity-60">{{ $count }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="space-y-4">
                @forelse ($testimonials as $review)
                    @php [$sourceLabel, $sourceTone, $sourceIcon] = $labels[$review->source]; @endphp
                    <article class="card p-6">
                        <header class="flex flex-wrap items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-100 font-display font-bold text-brand-600">
                                {{ mb_strtoupper(mb_substr($review->user->name ?? $review->name ?? '?', 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $review->user->name ?? $review->name ?? 'Anonymous' }}</p>
                                <p class="text-xs text-ink-muted">
                                    <span class="text-saffron">@for ($i = 1; $i <= 5; $i++)<i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star"></i>@endfor</span>
                                    · {{ ($review->publishedAtDate ? \Carbon\Carbon::parse($review->publishedAtDate) : $review->created_at)->format('d M Y') }}
                                </p>
                            </div>
                            <span class="badge {{ $sourceTone }}"><i class="{{ $sourceIcon }} text-[10px]"></i>{{ $sourceLabel }}</span>
                        </header>

                        @if ($review->description)
                            <p class="mt-4 whitespace-pre-line text-ink-soft">{{ $review->description }}</p>
                        @endif

                        @if ($review->order?->items->isNotEmpty())
                            <p class="mt-3 text-xs text-ink-muted">
                                Ordered: {{ $review->order->items->map(fn ($item) => $item->product->name ?? 'Deleted product')->join(', ') }}
                            </p>
                        @endif

                        @if ($review->images->isNotEmpty())
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($review->images as $image)
                                    <a href="{{ asset('storage/'.$image->image_path) }}" target="_blank" rel="noopener">
                                        <img src="{{ asset('storage/'.$image->image_path) }}" alt="Photo from the review" class="h-20 w-20 rounded-xl object-cover" loading="lazy" onerror="this.parentElement.remove()">
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if ($review->likes_count > 0)
                            <p class="mt-3 text-xs text-ink-muted"><i class="fa-regular fa-thumbs-up mr-1"></i>{{ $review->likes_count }} {{ $review->likes_count === 1 ? 'person found' : 'people found' }} this helpful</p>
                        @endif

                        @if ($review->reply)
                            <div class="mt-4 rounded-xl bg-sand p-4">
                                <p class="text-xs font-semibold text-ink-soft">
                                    Your reply
                                    @if ($review->replied_at)<span class="font-normal text-ink-muted">· {{ \Carbon\Carbon::parse($review->replied_at)->diffForHumans() }}</span>@endif
                                </p>
                                <p class="mt-1 whitespace-pre-line text-sm">{{ $review->reply }}</p>
                            </div>
                        @else
                            <form method="POST" action="{{ route('dashboard.testimonial.reply', $review) }}" class="mt-4"
                                  x-data="{ open: @js($errors->has('reply') && (string) old('_review') === (string) $review->id) }">
                                @csrf
                                <input type="hidden" name="_review" value="{{ $review->id }}">
                                <button type="button" x-show="!open" x-on:click="open = true; $nextTick(() => $refs.reply.focus())" class="btn-secondary !px-4 !py-1.5 text-xs">
                                    <i class="fa-solid fa-reply"></i>Reply
                                </button>
                                <div x-cloak x-show="open" class="space-y-2">
                                    <label for="reply-{{ $review->id }}" class="sr-only">Your reply</label>
                                    <textarea id="reply-{{ $review->id }}" x-ref="reply" name="reply" rows="3" maxlength="1000" required class="input"
                                              placeholder="Thank the customer, or explain what you'll improve…">{{ (string) old('_review') === (string) $review->id ? old('reply') : '' }}</textarea>
                                    @if ((string) old('_review') === (string) $review->id)
                                        @error('reply')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                    @endif
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="btn-ghost !px-4 !py-1.5 text-xs" x-on:click="open = false">Cancel</button>
                                        <button type="submit" class="btn-primary !px-4 !py-1.5 text-xs">Post reply</button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="card px-6 py-16 text-center">
                        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-saffron/20 text-2xl text-amber-600"><i class="fa-solid fa-star"></i></span>
                        <h2 class="mt-5 text-xl font-bold">{{ $unanswered ? 'All caught up' : 'No reviews yet' }}</h2>
                        <p class="mt-2 text-sm text-ink-muted">{{ $unanswered ? 'Every review has a reply.' : 'Customers can review an order once it is delivered.' }}</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-6">{{ $testimonials->links() }}</div>
        </div>
    </div>
</x-layouts.dashboard>
