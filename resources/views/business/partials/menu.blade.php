{{-- Menu tab: category filter, search, product cards and an options dialog. Prices are re-computed on the server. --}}
<div x-data="storeMenu(@js($menu), @js($ordering['available']), {{ $business->id }})">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter by category">
            <button type="button" @click="category = null" class="btn !px-4 !py-1.5"
                    :class="category === null ? 'bg-ink text-white' : 'bg-white text-ink-soft ring-1 ring-ink/10 hover:bg-sand'">All</button>
            @foreach ($business->categories as $category)
                <button type="button" @click="category = {{ $category->id }}" class="btn !px-4 !py-1.5"
                        :class="category === {{ $category->id }} ? 'bg-ink text-white' : 'bg-white text-ink-soft ring-1 ring-ink/10 hover:bg-sand'">{{ $category->name }}</button>
            @endforeach
        </div>
        <label class="relative block sm:w-72">
            <span class="sr-only">Search the menu</span>
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-ink-muted"></i>
            <input type="search" x-model.debounce.200ms="search" placeholder="Search the menu" class="input rounded-full pl-10">
        </label>
    </div>

    <p x-show="filtered.length === 0" class="mt-12 text-center text-ink-muted">
        {{ $menu->isEmpty() ? 'This business hasn\'t added its menu yet.' : 'Nothing matches your search.' }}
    </p>

    <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <template x-for="product in filtered" :key="product.id">
            <li class="card flex overflow-hidden" :class="!product.available && 'opacity-60'">
                <div class="flex min-w-0 flex-1 flex-col p-5">
                    <h3 class="font-sans text-base font-semibold" x-text="product.name"></h3>
                    <p class="mt-1 line-clamp-2 text-sm text-ink-muted" x-text="product.description"></p>
                    <div class="mt-auto flex items-center justify-between pt-4">
                        <span class="font-semibold" x-text="money(product.price)"></span>
                        <template x-if="product.available && canOrder">
                            <button type="button" class="btn-primary !px-4 !py-1.5" @click="open(product)" :aria-label="'Add ' + product.name">
                                <i class="fa-solid fa-plus"></i>Add
                            </button>
                        </template>
                        <span x-show="!product.available" class="badge bg-ink/5 text-ink-muted">Unavailable</span>
                    </div>
                </div>
                <template x-if="product.image">
                    <img :src="product.image" :alt="product.name" class="w-32 shrink-0 bg-sand object-cover" loading="lazy" x-on:error="$el.remove()">
                </template>
            </li>
        </template>
    </ul>

    @if ($business->menu)
        <p class="mt-8 text-sm text-ink-muted">
            <a href="{{ asset('storage/'.$business->menu) }}" target="_blank" rel="noopener" class="font-medium text-brand-600 hover:underline">
                <i class="fa-solid fa-file-lines"></i> See the full printed menu
            </a>
        </p>
    @endif

    {{-- Product options dialog --}}
    <div x-cloak x-show="selected" class="fixed inset-0 z-50 flex items-end justify-center bg-ink/40 p-4 sm:items-center"
         role="dialog" aria-modal="true" aria-labelledby="product-title" @keydown.escape.window="selected = null">
        <div class="card max-h-[90vh] w-full max-w-lg overflow-y-auto p-6" @click.outside="selected = null">
            <template x-if="selected">
                <form @submit.prevent="add()">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 id="product-title" class="text-2xl font-bold" x-text="selected.name"></h3>
                            <p class="mt-1 text-sm text-ink-muted" x-text="selected.description"></p>
                        </div>
                        <button type="button" class="btn-ghost !px-3" @click="selected = null" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                    </div>

                    <template x-for="group in selected.groups" :key="group.id">
                        <fieldset class="mt-6">
                            <legend class="flex w-full items-center justify-between text-sm font-semibold">
                                <span x-text="group.name"></span>
                                <span class="text-xs font-medium text-ink-muted"
                                      x-text="(group.required ? 'Required' : 'Optional') + (group.max > 1 ? ' · up to ' + group.max : (group.max === 1 ? ' · choose 1' : ''))"></span>
                            </legend>
                            <div class="mt-2 divide-y divide-ink/5 rounded-xl ring-1 ring-ink/10">
                                <template x-for="option in group.options" :key="option.id">
                                    <label class="flex cursor-pointer items-center gap-3 px-4 py-3 text-sm">
                                        <input :type="group.max === 1 ? 'radio' : 'checkbox'" :name="'group-' + group.id"
                                               class="text-brand-500 focus:ring-brand-500" :class="group.max === 1 ? 'rounded-full' : 'rounded'"
                                               :checked="isPicked(group, option)" @change="toggle(group, option)"
                                               :disabled="group.max > 1 && !isPicked(group, option) && picks[group.id].length >= group.max">
                                        <span class="flex-1" x-text="option.name"></span>
                                        <span class="text-ink-muted" x-show="option.price > 0" x-text="'+' + money(option.price)"></span>
                                    </label>
                                </template>
                            </div>
                        </fieldset>
                    </template>

                    <label class="mt-6 block text-sm font-semibold">
                        Note for the kitchen <span class="font-normal text-ink-muted">(optional)</span>
                        <textarea x-model="note" rows="2" maxlength="500" class="input mt-2" placeholder="e.g. less spicy, no peanuts"></textarea>
                    </label>

                    <p x-show="error" x-text="error" class="mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700"></p>

                    <div class="mt-6 flex items-center gap-4">
                        <div class="flex items-center gap-2" role="group" aria-label="Quantity">
                            <button type="button" class="grid h-9 w-9 place-items-center rounded-full ring-1 ring-ink/10 hover:bg-sand" @click="quantity = Math.max(1, quantity - 1)" aria-label="Decrease quantity"><i class="fa-solid fa-minus text-xs"></i></button>
                            <span class="w-6 text-center font-semibold" x-text="quantity"></span>
                            <button type="button" class="grid h-9 w-9 place-items-center rounded-full ring-1 ring-ink/10 hover:bg-sand" @click="quantity++" aria-label="Increase quantity"><i class="fa-solid fa-plus text-xs"></i></button>
                        </div>
                        <button type="submit" class="btn-primary flex-1" :disabled="busy">
                            <span>Add to cart</span><span x-text="'· ' + money(total)"></span>
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('storeMenu', (menu, canOrder, businessId) => ({
                menu, canOrder, businessId,
                category: null,
                search: '',
                selected: null,
                picks: {},
                quantity: 1,
                note: '',
                error: null,
                busy: false,

                get filtered() {
                    const term = this.search.trim().toLowerCase();
                    return this.menu.filter((product) =>
                        (this.category === null || product.categories.includes(this.category))
                        && (term === '' || (product.name + ' ' + product.description).toLowerCase().includes(term)));
                },

                get total() {
                    if (!this.selected) return 0;
                    const extras = this.selected.groups.flatMap((group) =>
                        group.options.filter((option) => this.picks[group.id].includes(option.id)))
                        .reduce((sum, option) => sum + option.price, 0);
                    return (this.selected.price + extras) * this.quantity;
                },

                money(amount) {
                    return 'A$' + Number(amount).toFixed(2);
                },

                open(product) {
                    this.selected = product;
                    this.picks = Object.fromEntries(product.groups.map((group) => [group.id, []]));
                    this.quantity = 1;
                    this.note = '';
                    this.error = null;
                },

                isPicked(group, option) {
                    return this.picks[group.id].includes(option.id);
                },

                toggle(group, option) {
                    const picked = this.picks[group.id];
                    if (group.max === 1) {
                        this.picks[group.id] = picked.includes(option.id) && !group.required ? [] : [option.id];
                    } else if (picked.includes(option.id)) {
                        this.picks[group.id] = picked.filter((id) => id !== option.id);
                    } else if (group.max === 0 || picked.length < group.max) {
                        picked.push(option.id);
                    }
                },

                async add() {
                    const missing = this.selected.groups.find((group) => group.required && this.picks[group.id].length === 0);
                    if (missing) {
                        this.error = 'Please choose an option for "' + missing.name + '".';
                        return;
                    }

                    this.busy = true;
                    const options = this.selected.groups
                        .filter((group) => this.picks[group.id].length > 0)
                        .map((group) => ({ group_id: group.id, selected: this.picks[group.id].map((id) => ({ id })) }));

                    const added = await Alpine.store('cart').add({
                        product_id: this.selected.id,
                        business_id: this.businessId,
                        quantity: this.quantity,
                        note: this.note || null,
                        options: JSON.stringify(options),
                    });

                    this.busy = false;
                    if (added) {
                        this.selected = null;
                    } else {
                        this.error = Alpine.store('cart').error;
                    }
                },
            }));
        });
    </script>
@endpush
