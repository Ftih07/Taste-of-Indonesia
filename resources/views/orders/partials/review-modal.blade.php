{{-- Review form for a delivered order. Expects to sit inside an element with x-data="{ reviewing }". --}}
@php $mine = (int) old('order_id') === $order->id; @endphp

<template x-teleport="body">
    <div x-show="reviewing" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4"
         @keydown.escape.window="reviewing = false" role="dialog" aria-modal="true" aria-labelledby="review-title-{{ $order->id }}">
        <form method="POST" action="{{ route('partner.orders.review.store') }}" enctype="multipart/form-data"
              class="card max-h-[90vh] w-full max-w-lg overflow-y-auto p-6" @click.outside="reviewing = false"
              x-data="{ rating: @js($mine ? (int) old('rating') : 0), hover: 0 }">
            @csrf
            <input type="hidden" name="order_id" value="{{ $order->id }}">

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="review-title-{{ $order->id }}" class="text-2xl font-bold">Rate your order</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ $order->business->name ?? 'Store' }} · #{{ $order->order_number }}</p>
                </div>
                <button type="button" @click="reviewing = false" class="btn-ghost !p-2" aria-label="Close"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            @if ($mine && $errors->any())
                <ul class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            <fieldset class="mt-6">
                <legend class="text-sm font-medium">Your rating</legend>
                <input type="hidden" name="rating" :value="rating || ''">
                <div class="mt-2 flex gap-1" @mouseleave="hover = 0">
                    @foreach (range(1, 5) as $star)
                        <button type="button" @click="rating = {{ $star }}" @mouseenter="hover = {{ $star }}"
                                class="text-3xl transition" :class="(hover || rating) >= {{ $star }} ? 'text-saffron' : 'text-ink/15'"
                                aria-label="{{ $star }} {{ \Illuminate\Support\Str::plural('star', $star) }}" :aria-pressed="rating === {{ $star }}">
                            <i class="fa-solid fa-star"></i>
                        </button>
                    @endforeach
                </div>
            </fieldset>

            <label class="mt-5 block text-sm font-medium">What did you think?
                <textarea name="description" rows="4" required maxlength="2000" class="input mt-1"
                          placeholder="What did you enjoy? Anything the store could do better?">{{ $mine ? old('description') : '' }}</textarea>
            </label>

            <label class="mt-5 block text-sm font-medium">Photos <span class="font-normal text-ink-muted">(optional, up to 5, 2 MB each)</span>
                <input type="file" name="images[]" multiple accept="image/*"
                       class="input mt-1 file:mr-3 file:rounded-full file:border-0 file:bg-sand file:px-4 file:py-2 file:text-sm file:font-medium">
            </label>

            <p class="mt-5 text-xs text-ink-muted">
                You ordered: {{ $order->items->map(fn ($item) => $item->quantity.'× '.($item->product->name ?? 'Unknown product'))->implode(', ') }}
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" @click="reviewing = false" class="btn-ghost">Cancel</button>
                <button type="submit" class="btn-primary" :disabled="! rating">Post review</button>
            </div>
        </form>
    </div>
</template>
