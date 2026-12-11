<x-layouts.dashboard title="Menu">
    @php $canSell = $business->orders_status === App\Enums\OrdersActivation::Approved; @endphp

    <x-dashboard.header title="Menu" subtitle="Your products, the categories that group them on your store page, and the choices customers can add.">
        <x-slot:actions>
            <a href="{{ route('dashboard.product.create') }}" class="btn-primary"><i class="fa-solid fa-plus"></i>Add product</a>
        </x-slot:actions>
    </x-dashboard.header>

    @if ($errors->any())
        <div class="mb-6 rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
            <p class="font-semibold">That didn't save.</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-data="{ tab: @js(old('_tab')) || location.hash.slice(1) || 'products' }"
         x-init="$watch('tab', (value) => history.replaceState(null, '', value === 'products' ? location.pathname + location.search : '#' + value))">
        <div class="mb-6 flex gap-1 overflow-x-auto rounded-full bg-white p-1 shadow-card sm:w-fit" role="tablist">
            @foreach ([['products', 'Products', $total], ['categories', 'Categories', $categories->count()], ['option-groups', 'Option groups', $optionGroups->count()]] as [$key, $label, $count])
                <button type="button" role="tab" x-on:click="tab = @js($key)" :aria-selected="tab === @js($key)"
                        class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="tab === @js($key) ? 'bg-ink text-white' : 'text-ink-soft hover:text-ink'">
                    {{ $label }} <span class="text-xs opacity-60">{{ $count }}</span>
                </button>
            @endforeach
        </div>

        {{-- Products --}}
        <section x-show="tab === 'products'" role="tabpanel">
            @unless ($canSell)
                <p class="mb-4 rounded-2xl bg-saffron/15 px-5 py-3 text-sm text-ink-soft">
                    <i class="fa-solid fa-circle-info mr-1 text-amber-600"></i>
                    You can put products on sale once your store is approved. You can already add and edit them.
                </p>
            @endunless

            <form method="GET" action="{{ route('dashboard.product') }}" class="card mb-4 grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_12rem_12rem_12rem_auto]"
                  x-on:change="$el.requestSubmit()">
                <label class="relative block">
                    <span class="sr-only">Search products</span>
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-muted"></i>
                    <input type="search" name="name" value="{{ request('name') }}" placeholder="Search products" class="input pl-11">
                </label>
                <select name="category" class="input" aria-label="Category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="option_group" class="input" aria-label="Option group">
                    <option value="">Any options</option>
                    @foreach ($optionGroups as $group)
                        <option value="{{ $group->id }}" @selected((string) request('option_group') === (string) $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
                <select name="availability" class="input" aria-label="Availability">
                    <option value="">Any availability</option>
                    <option value="on_sale" @selected(request('availability') === 'on_sale')>On sale</option>
                    <option value="hidden" @selected(request('availability') === 'hidden')>Hidden</option>
                    <option value="sold_out" @selected(request('availability') === 'sold_out')>Sold out</option>
                </select>
                @if ($filtered)
                    <a href="{{ route('dashboard.product') }}" class="btn-ghost">Clear</a>
                @else
                    <button type="submit" class="btn-secondary lg:hidden">Search</button>
                @endif
            </form>

            @if ($products->isEmpty())
                <div class="card px-6 py-16 text-center">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-2xl text-brand-500"><i class="fa-solid fa-utensils"></i></span>
                    @if ($filtered)
                        <h2 class="mt-5 text-xl font-bold">No products match</h2>
                        <a href="{{ route('dashboard.product') }}" class="btn-secondary mt-5">Show all products</a>
                    @else
                        <h2 class="mt-5 text-xl font-bold">Add your first product</h2>
                        <p class="mx-auto mt-2 max-w-sm text-sm text-ink-muted">Customers can order once at least one product is on sale.</p>
                        <a href="{{ route('dashboard.product.create') }}" class="btn-primary mt-5"><i class="fa-solid fa-plus"></i>Add product</a>
                    @endif
                </div>
            @else
                <ul class="card divide-y divide-ink/5">
                    @foreach ($products as $product)
                        <li class="flex flex-wrap items-center gap-4 p-4 sm:flex-nowrap">
                            <span class="relative grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-sand text-xl text-ink/20">
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="" class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.remove()">
                                @endif
                                <i class="fa-solid fa-bowl-food"></i>
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $product->name }}</p>
                                <p class="mt-0.5 text-sm text-ink-muted">
                                    <span class="font-semibold text-ink">A${{ number_format($product->price, 2) }}</span>
                                    · <span @class(['font-medium text-red-600' => $product->stock <= 0])>{{ $product->stock <= 0 ? 'Sold out' : $product->stock.' in stock' }}</span>
                                    @if ($product->serving) · {{ $product->serving }} @endif
                                </p>
                                @if ($product->categories->isNotEmpty() || $product->optionGroups->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($product->categories as $category)
                                            <span class="badge bg-brand-50 text-brand-700">{{ $category->name }}</span>
                                        @endforeach
                                        @foreach ($product->optionGroups as $group)
                                            <span class="badge bg-sand text-ink-soft"><i class="fa-solid fa-sliders text-[10px]"></i>{{ $group->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="flex w-full items-center justify-between gap-2 sm:w-auto sm:justify-end">
                                <div x-data="sellToggle({{ $product->id }}, @js((bool) $product->is_sell))" class="flex items-center gap-2">
                                    <button type="button" role="switch" :aria-checked="on.toString()" x-on:click="toggle()" :disabled="busy || {{ $canSell ? 'false' : 'true' }}"
                                            class="relative h-6 w-11 shrink-0 rounded-full transition disabled:cursor-not-allowed disabled:opacity-50"
                                            :class="on ? 'bg-emerald-500' : 'bg-ink/15'"
                                            aria-label="On sale: {{ $product->name }}">
                                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition" :class="on && 'translate-x-5'"></span>
                                    </button>
                                    <span class="w-14 text-xs font-medium text-ink-muted" x-text="on ? 'On sale' : 'Hidden'"></span>
                                </div>
                                <div class="flex items-center">
                                    <a href="{{ route('dashboard.product.edit', $product->id) }}" class="btn-ghost !px-3" aria-label="Edit {{ $product->name }}"><i class="fa-solid fa-pen"></i></a>
                                    <form method="POST" action="{{ route('dashboard.product.destroy', $product->id) }}"
                                          x-on:submit="if (! confirm(@js('Delete '.$product->name.'? Past orders keep showing it.'))) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost !px-3 text-red-600 hover:bg-red-50 hover:text-red-700" aria-label="Delete {{ $product->name }}"><i class="fa-solid fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Categories --}}
        <section x-cloak x-show="tab === 'categories'" role="tabpanel" class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
            <div class="card">
                @forelse ($categories as $category)
                    <div x-data="{ editing: false }" class="flex items-center gap-3 border-b border-ink/5 px-5 py-3 last:border-0">
                        <template x-if="!editing">
                            <div class="flex flex-1 items-center gap-3">
                                <span class="flex-1 font-medium">{{ $category->name }}</span>
                                <span class="text-xs text-ink-muted">{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</span>
                                <button type="button" class="btn-ghost !px-3" x-on:click="editing = true" aria-label="Rename {{ $category->name }}"><i class="fa-solid fa-pen"></i></button>
                                <form method="POST" action="{{ route('dashboard.product.category.destroy', $category->id) }}"
                                      x-on:submit="if (! confirm(@js('Delete the category '.$category->name.'? Its products stay on your menu.'))) $event.preventDefault()">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost !px-3 text-red-600 hover:bg-red-50" aria-label="Delete {{ $category->name }}"><i class="fa-solid fa-trash-can"></i></button>
                                </form>
                            </div>
                        </template>
                        <template x-if="editing">
                            <form method="POST" action="{{ route('dashboard.product.category.update', $category->id) }}" class="flex flex-1 gap-2">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_tab" value="categories">
                                <input name="name" value="{{ $category->name }}" required maxlength="255" class="input flex-1" aria-label="Category name" x-init="$el.focus()">
                                <button type="submit" class="btn-primary !px-4">Save</button>
                                <button type="button" class="btn-ghost !px-3" x-on:click="editing = false">Cancel</button>
                            </form>
                        </template>
                    </div>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-ink-muted">No categories yet. They group your products on your store page, e.g. "Mains" or "Drinks".</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('dashboard.product.category.store') }}" class="card space-y-3 p-5">
                @csrf
                <input type="hidden" name="_tab" value="categories">
                <h2 class="text-lg font-bold">New category</h2>
                <input name="name" required maxlength="255" class="input" placeholder="e.g. Mains" aria-label="Category name">
                <button type="submit" class="btn-primary w-full"><i class="fa-solid fa-plus"></i>Add category</button>
            </form>
        </section>

        {{-- Option groups --}}
        <section x-cloak x-show="tab === 'option-groups'" role="tabpanel" class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start">
            <div class="space-y-4">
                @forelse ($optionGroups as $group)
                    <div class="card p-5" x-data="{ editing: @js((string) old('_group') === (string) $group->id) }" x-on:close-edit="editing = false">
                        <div x-show="!editing" class="flex items-start gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $group->name }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $group->is_required ? 'Required' : 'Optional' }}
                                    · {{ $group->max_selection ? 'up to '.$group->max_selection : 'no limit' }}
                                    · used by {{ $group->products_count }} {{ Str::plural('product', $group->products_count) }}
                                </p>
                                <ul class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach ($group->options as $option)
                                        <li class="badge bg-sand text-ink-soft">{{ $option->name }}@if ($option->price > 0)<span class="text-ink-muted">+A${{ number_format($option->price, 2) }}</span>@endif</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="btn-ghost !px-3" x-on:click="editing = true" aria-label="Edit {{ $group->name }}"><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" action="{{ route('dashboard.product.optionGroup.destroy', $group->id) }}"
                                  x-on:submit="if (! confirm(@js('Delete the option group '.$group->name.'?'))) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-ghost !px-3 text-red-600 hover:bg-red-50" aria-label="Delete {{ $group->name }}"><i class="fa-solid fa-trash-can"></i></button>
                            </form>
                        </div>
                        <div x-cloak x-show="editing">
                            @include('dashboard.products.partials.option-group-form', ['group' => $group])
                        </div>
                    </div>
                @empty
                    <div class="card px-6 py-12 text-center text-sm text-ink-muted">
                        No option groups yet. Use them for choices like spice level, size or extra toppings, then attach them to products.
                    </div>
                @endforelse
            </div>

            <div class="card p-5">
                <h2 class="mb-4 text-lg font-bold">New option group</h2>
                @include('dashboard.products.partials.option-group-form', ['group' => null])
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('sellToggle', (id, initial) => ({
                    on: initial,
                    busy: false,
                    async toggle() {
                        this.busy = true;
                        try {
                            const response = await fetch(@js(route('dashboard.product.toggle-sell')), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                },
                                body: JSON.stringify({ product_id: id }),
                            });
                            const data = await response.json();
                            if (! data.success) throw new Error(data.message);
                            this.on = data.is_sell;
                        } catch (error) {
                            alert(error.message || 'Could not update the product. Please try again.');
                        } finally {
                            this.busy = false;
                        }
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.dashboard>
