{{-- Slide-over cart, driven by Alpine.store('cart') (resources/js/cart.js). --}}
<div x-data x-cloak x-show="$store.cart.open" class="relative z-50" role="dialog" aria-modal="true" aria-labelledby="cart-title"
     @keydown.escape.window="$store.cart.open = false">
    <div x-show="$store.cart.open" x-transition.opacity class="fixed inset-0 bg-ink/40" @click="$store.cart.open = false"></div>

    <div x-show="$store.cart.open"
         x-transition:enter="transform transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transform transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
         class="fixed inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-ink/5 px-6 py-4">
            <h2 id="cart-title" class="text-xl font-bold">Your cart</h2>
            <button type="button" class="btn-ghost !px-3" @click="$store.cart.open = false" aria-label="Close cart"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <p x-show="$store.cart.error" x-text="$store.cart.error" class="mx-6 mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700"></p>

        <div class="flex-1 overflow-y-auto px-6 py-4">
            <template x-if="$store.cart.items.length === 0">
                <div class="flex h-full flex-col items-center justify-center text-center text-ink-muted">
                    <i class="fa-solid fa-bag-shopping text-4xl text-ink/15"></i>
                    <p class="mt-4">Your cart is empty.</p>
                    <a href="{{ route('tokorestoran') }}" class="btn-secondary mt-6">Find something to eat</a>
                </div>
            </template>

            {{-- Each business is a separate order --}}
            <template x-for="group in $store.cart.groups" :key="group.business.id">
                <section class="mb-6">
                    <h3 class="font-sans text-sm font-semibold text-ink" x-text="group.business.name"></h3>
                    <ul class="mt-3 divide-y divide-ink/5">
                        <template x-for="item in group.items" :key="item.id">
                            <li class="flex gap-3 py-3">
                                <img :src="item.product.image_url" alt="" class="h-16 w-16 shrink-0 rounded-xl bg-sand object-cover" x-on:error="$el.src = '{{ asset('assets/images/logo/logo.png') }}'">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium" x-text="item.product.name"></p>
                                    <p class="truncate text-xs text-ink-muted" x-text="item.options.join(', ')"></p>
                                    <div class="mt-2 flex items-center gap-2">
                                        <button type="button" class="grid h-7 w-7 place-items-center rounded-full border border-ink/10 hover:bg-sand" @click="$store.cart.setQuantity(item, item.quantity - 1)" :aria-label="'Remove one ' + item.product.name"><i class="fa-solid fa-minus text-xs"></i></button>
                                        <span class="w-6 text-center text-sm font-semibold" x-text="item.quantity"></span>
                                        <button type="button" class="grid h-7 w-7 place-items-center rounded-full border border-ink/10 hover:bg-sand" @click="$store.cart.setQuantity(item, item.quantity + 1)" :aria-label="'Add one ' + item.product.name"><i class="fa-solid fa-plus text-xs"></i></button>
                                    </div>
                                </div>
                                <p class="text-sm font-semibold" x-text="'A$' + Number(item.total_price).toFixed(2)"></p>
                            </li>
                        </template>
                    </ul>
                    <a :href="group.business.checkout_url" class="btn-primary mt-3 w-full">
                        Checkout · <span x-text="'A$' + group.total.toFixed(2)"></span>
                    </a>
                </section>
            </template>
        </div>
    </div>
</div>
