{{-- Slide-over cart, driven by Alpine.store('cart') (resources/js/cart.js). --}}
<div x-data x-cloak x-show="$store.cart.open" class="relative z-50" role="dialog" aria-modal="true" aria-labelledby="cart-title"
     @keydown.escape.window="$store.cart.open = false; $store.cart.editing = null">
    <div x-show="$store.cart.open" x-transition.opacity class="fixed inset-0 bg-ink/40" @click="$store.cart.open = false; $store.cart.editing = null"></div>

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
                                    <p x-show="item.note" class="mt-0.5 truncate text-xs italic text-ink-soft"><i class="fa-regular fa-note-sticky mr-1"></i><span x-text="item.note"></span></p>
                                    <div class="mt-2 flex items-center gap-2">
                                        <button type="button" class="grid h-7 w-7 place-items-center rounded-full border border-ink/10 hover:bg-sand" @click="$store.cart.setQuantity(item, item.quantity - 1)" :aria-label="'Remove one ' + item.product.name"><i class="fa-solid fa-minus text-xs"></i></button>
                                        <span class="w-6 text-center text-sm font-semibold" x-text="item.quantity"></span>
                                        <button type="button" class="grid h-7 w-7 place-items-center rounded-full border border-ink/10 hover:bg-sand" @click="$store.cart.setQuantity(item, item.quantity + 1)" :aria-label="'Add one ' + item.product.name"><i class="fa-solid fa-plus text-xs"></i></button>
                                        <button type="button" class="ml-2 text-xs font-semibold text-brand-600 hover:underline" @click="$store.cart.edit(item)" :aria-label="'Edit options and note for ' + item.product.name">
                                            <i class="fa-solid fa-pen mr-0.5"></i>Edit
                                        </button>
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

        {{-- Edit options, note and quantity of one line (prices recomputed on the server) --}}
        <div x-show="$store.cart.editing" x-transition.opacity class="absolute inset-0 z-10 flex flex-col bg-white"
             role="dialog" aria-modal="true" aria-labelledby="cart-edit-title" @keydown.escape.stop="$store.cart.editing = null">
            <template x-if="$store.cart.editing">
                <form class="flex h-full flex-col" @submit.prevent="$store.cart.saveEdit()">
                    <div class="flex items-center justify-between gap-3 border-b border-ink/5 px-6 py-4">
                        <div class="min-w-0">
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-muted">Edit item</p>
                            <h3 id="cart-edit-title" class="truncate text-xl font-bold" x-text="$store.cart.editing.name"></h3>
                        </div>
                        <button type="button" class="btn-ghost !px-3" @click="$store.cart.editing = null" aria-label="Back to cart"><i class="fa-solid fa-xmark text-lg"></i></button>
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-4">
                        <template x-for="group in $store.cart.editing.groups" :key="group.id">
                            <fieldset class="mb-6">
                                <legend class="flex w-full items-center justify-between text-sm font-semibold">
                                    <span x-text="group.name"></span>
                                    <span class="text-xs font-medium text-ink-muted"
                                          x-text="(group.required ? 'Required' : 'Optional') + (group.max > 1 ? ' · up to ' + group.max : (group.max === 1 ? ' · choose 1' : ''))"></span>
                                </legend>
                                <div class="mt-2 divide-y divide-ink/5 rounded-xl ring-1 ring-ink/10">
                                    <template x-for="option in group.options" :key="option.id">
                                        <label class="flex cursor-pointer items-center gap-3 px-4 py-3 text-sm">
                                            <input :type="group.max === 1 ? 'radio' : 'checkbox'" :name="'edit-group-' + group.id"
                                                   class="text-brand-500 focus:ring-brand-500" :class="group.max === 1 ? 'rounded-full' : 'rounded'"
                                                   :checked="$store.cart.isPicked(group, option)" @change="$store.cart.toggle(group, option)"
                                                   :disabled="group.max > 1 && ! $store.cart.isPicked(group, option) && $store.cart.editing.picks[group.id].length >= group.max">
                                            <span class="flex-1" x-text="option.name"></span>
                                            <span class="text-ink-muted" x-show="option.price > 0" x-text="'+A$' + option.price.toFixed(2)"></span>
                                        </label>
                                    </template>
                                </div>
                            </fieldset>
                        </template>

                        <label class="block text-sm font-semibold">
                            Note for the kitchen <span class="font-normal text-ink-muted">(optional)</span>
                            <textarea x-model="$store.cart.editing.note" rows="2" maxlength="500" class="input mt-2" placeholder="e.g. less spicy, no peanuts"></textarea>
                        </label>

                        <p x-show="$store.cart.editing.error" x-text="$store.cart.editing.error" class="mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700"></p>
                    </div>

                    <div class="flex items-center gap-4 border-t border-ink/5 px-6 py-4">
                        <div class="flex items-center gap-2" role="group" aria-label="Quantity">
                            <button type="button" class="grid h-9 w-9 place-items-center rounded-full ring-1 ring-ink/10 hover:bg-sand" @click="$store.cart.editing.quantity = Math.max(1, $store.cart.editing.quantity - 1)" aria-label="Decrease quantity"><i class="fa-solid fa-minus text-xs"></i></button>
                            <span class="w-6 text-center font-semibold" x-text="$store.cart.editing.quantity"></span>
                            <button type="button" class="grid h-9 w-9 place-items-center rounded-full ring-1 ring-ink/10 hover:bg-sand" @click="$store.cart.editing.quantity++" aria-label="Increase quantity"><i class="fa-solid fa-plus text-xs"></i></button>
                        </div>
                        <button type="submit" class="btn-primary flex-1" :disabled="$store.cart.editing.busy">
                            <span>Save changes</span><span x-text="'· A$' + $store.cart.editTotal.toFixed(2)"></span>
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
