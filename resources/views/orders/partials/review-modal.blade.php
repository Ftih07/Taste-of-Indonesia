{{-- Review form for a delivered order. Expects to sit inside an element with x-data="{ reviewing }". --}}
@php $mine = (int) old('order_id') === $order->id; @endphp

<template x-teleport="body">
    <div x-show="reviewing" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-ink/60 p-4"
         @keydown.escape.window="reviewing = false" role="dialog" aria-modal="true" aria-labelledby="review-title-{{ $order->id }}">
        <form method="POST" action="{{ route('partner.orders.review.store') }}" enctype="multipart/form-data"
              class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-3xl bg-white shadow-2xl" @click.outside="reviewing = false">
            @csrf
            <input type="hidden" name="order_id" value="{{ $order->id }}">

            <header class="flex items-start justify-between gap-4 bg-gradient-to-br from-orange-500 to-amber-500 px-6 py-5 text-white">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-white/20"><i class="fa-solid fa-star"></i></span>
                    <div>
                        <h2 id="review-title-{{ $order->id }}" class="font-sans text-lg font-bold">Share Your Experience</h2>
                        <p class="text-sm text-white/85">Order #{{ $order->order_number }} Review</p>
                    </div>
                </div>
                <button type="button" @click="reviewing = false" class="text-white/80 hover:text-white" aria-label="Close"><i class="fa-solid fa-xmark text-xl"></i></button>
            </header>

            <div class="space-y-5 p-6">
                @if ($mine && $errors->any())
                    <ul class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif

                <label class="block">
                    <span class="font-semibold"><i class="fa-solid fa-star mr-1 text-amber-500"></i>Rating</span>
                    <select name="rating" required class="input mt-2 border-2 border-orange-200">
                        <option value="">Choose your rating...</option>
                        @foreach ([5 => 'Outstanding! Exceeded expectations', 4 => 'Very Good! Highly satisfied', 3 => 'Good! Met expectations', 2 => 'Fair! Room for improvement', 1 => 'Poor! Needs significant improvement'] as $stars => $text)
                            <option value="{{ $stars }}" @selected($mine && (int) old('rating') === $stars)>{{ str_repeat('⭐', $stars) }} - {{ $text }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="font-semibold"><i class="fa-solid fa-pen mr-1 text-orange-500"></i>Your Review</span>
                    <textarea name="description" rows="5" required maxlength="2000" class="input mt-2 border-2 border-orange-200"
                              placeholder="Share your detailed experience with this order. What did you love? What could be improved? Your feedback helps us serve you better!">{{ $mine ? old('description') : '' }}</textarea>
                    <span class="mt-1 block text-xs text-ink-muted">Minimum 20 characters recommended for a helpful review</span>
                </label>

                <label class="block">
                    <span class="font-semibold"><i class="fa-solid fa-camera mr-1 text-orange-500"></i>Photos <span class="font-normal text-ink-muted">(optional)</span></span>
                    <input type="file" name="images[]" multiple accept="image/*" class="input mt-2 border-2 border-orange-200">
                    <span class="mt-1 block text-xs text-ink-muted">Up to 5 photos of your food (JPG, PNG — max 2 MB each)</span>
                </label>

                <div>
                    <p class="font-semibold"><i class="fa-solid fa-receipt mr-1 text-orange-500"></i>Order Summary</p>
                    <ul class="mt-2 space-y-2">
                        @foreach ($order->items as $item)
                            <li class="flex items-center justify-between rounded-xl bg-orange-50 px-4 py-2 text-sm">
                                <span class="font-medium">{{ $item->product->name ?? 'Unknown Product' }}</span>
                                <span class="font-bold text-orange-600">x{{ $item->quantity }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <footer class="flex justify-end gap-3 border-t border-orange-100 px-6 py-4">
                <button type="button" @click="reviewing = false" class="rounded-2xl bg-gradient-to-br from-gray-500 to-gray-600 px-6 py-2.5 font-medium text-white">Cancel</button>
                <button type="submit" class="rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-600 px-6 py-2.5 font-medium text-white shadow-[0_8px_20px_-4px_rgba(16,185,129,0.4)]">
                    <i class="fa-solid fa-paper-plane mr-1"></i>Submit Review
                </button>
            </footer>
        </form>
    </div>
</template>
