@php
    $editing = $product->exists;
    $selectedCategories = array_map('intval', old('categories', $product->categories?->pluck('id')->all() ?? []));
    $selectedGroups = array_map('intval', old('option_groups', $product->optionGroups?->pluck('id')->all() ?? []));
    $hasShippingDetails = collect(['weight', 'length', 'width', 'height', 'max_distance'])->contains(fn ($field) => filled(old($field, $product->{$field})));
@endphp

<x-layouts.dashboard :title="$editing ? 'Edit '.$product->name : 'Add product'">
    <x-dashboard.header :title="$editing ? 'Edit product' : 'Add product'" :back="route('dashboard.product')"
                        :subtitle="$editing ? $product->name : 'New products go on sale straight away once your store is approved.'" />

    <form method="POST" action="{{ $editing ? route('dashboard.product.update', $product->id) : route('dashboard.product.store') }}" enctype="multipart/form-data"
          class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start"
          x-data="{ preview: @js($product->image ? asset('storage/'.$product->image) : null) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            @if ($errors->any())
                <div class="rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                    <p class="font-semibold">Please check the highlighted fields.</p>
                </div>
            @endif

            <section class="card space-y-5 p-6">
                <h2 class="text-xl font-bold">Details</h2>
                <x-form.input name="name" label="Name" :value="$product->name" required maxlength="255" placeholder="e.g. Nasi Goreng Kampung" />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-form.input name="price" label="Price (A$)" type="number" :value="$product->price" required min="0" max="100000" step="0.01" placeholder="0.00" />
                    <x-form.input name="stock" label="In stock" type="number" :value="$product->stock" required min="0" step="1" />
                    <x-form.input name="serving" label="Serving" :value="$product->serving" maxlength="255" placeholder="e.g. 1 person" />
                </div>
                <div>
                    <label for="desc" class="block text-sm font-medium">Description <span class="font-normal text-ink-muted">(optional)</span></label>
                    <textarea id="desc" name="desc" rows="4" maxlength="5000" @class(['input mt-1.5', 'border-red-400' => $errors->has('desc')])
                              placeholder="Ingredients, taste, allergens…">{{ old('desc', $product->desc) }}</textarea>
                    @error('desc')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </section>

            <section class="card space-y-5 p-6">
                <div>
                    <h2 class="text-xl font-bold">On your menu</h2>
                    <p class="mt-1 text-sm text-ink-muted">Categories group products on your store page. Option groups let customers pick extras.</p>
                </div>

                <fieldset>
                    <legend class="text-sm font-medium">Categories</legend>
                    @if ($categories->isEmpty())
                        <p class="mt-2 text-sm text-ink-muted">No categories yet. <a href="{{ route('dashboard.product') }}#categories" class="font-semibold text-brand-600 hover:underline">Create one</a>.</p>
                    @else
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($categories as $category)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedCategories, true)) class="peer sr-only">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-ink/10 px-3 py-1.5 text-sm transition hover:border-ink/20 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                        {{ $category->name }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('categories.*')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <fieldset>
                    <legend class="text-sm font-medium">Option groups</legend>
                    @if ($optionGroups->isEmpty())
                        <p class="mt-2 text-sm text-ink-muted">No option groups yet. <a href="{{ route('dashboard.product') }}#option-groups" class="font-semibold text-brand-600 hover:underline">Create one</a>, e.g. spice level or size.</p>
                    @else
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($optionGroups as $group)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-ink/10 p-3 transition hover:border-ink/20 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                    <input type="checkbox" name="option_groups[]" value="{{ $group->id }}" @checked(in_array($group->id, $selectedGroups, true))
                                           class="mt-0.5 rounded border-ink/20 text-brand-500 focus:ring-brand-500">
                                    <span class="min-w-0 text-sm">
                                        <span class="block font-medium">{{ $group->name }}</span>
                                        <span class="block truncate text-xs text-ink-muted">{{ $group->options->pluck('name')->join(', ') }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('option_groups.*')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>
            </section>

            <details class="card group p-6" @if ($hasShippingDetails || $errors->hasAny(['weight', 'length', 'width', 'height', 'max_distance'])) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between">
                    <span>
                        <span class="block font-display text-xl font-bold">Delivery details</span>
                        <span class="block text-sm text-ink-muted">Optional. Weight and size are used for weight-based delivery fees.</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-ink-muted transition group-open:rotate-180"></i>
                </summary>
                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form.input name="weight" label="Weight (g)" type="number" :value="$product->weight" min="0" step="0.01" />
                    <x-form.input name="max_distance" label="Delivers up to (km)" type="number" :value="$product->max_distance" min="1" step="0.1" hint="Leave empty for no limit." />
                    <div class="grid grid-cols-3 gap-3 sm:col-span-2">
                        <x-form.input name="length" label="Length (cm)" type="number" :value="$product->length" min="0" step="0.01" />
                        <x-form.input name="width" label="Width (cm)" type="number" :value="$product->width" min="0" step="0.01" />
                        <x-form.input name="height" label="Height (cm)" type="number" :value="$product->height" min="0" step="0.01" />
                    </div>
                </div>
            </details>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-8">
            <section class="card p-6">
                <h2 class="text-lg font-bold">Photo</h2>
                <label class="mt-3 block cursor-pointer">
                    <span class="relative grid aspect-[4/3] place-items-center overflow-hidden rounded-xl border-2 border-dashed border-ink/15 bg-sand text-ink-muted transition hover:border-brand-300">
                        <img x-show="preview" :src="preview" alt="" class="absolute inset-0 h-full w-full object-cover" x-on:error="preview = null">
                        <span x-show="!preview" class="text-center text-sm"><i class="fa-regular fa-image block text-3xl"></i><span class="mt-2 block">Choose a photo</span></span>
                    </span>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only"
                           x-on:change="const file = $event.target.files[0]; if (file) preview = URL.createObjectURL(file)">
                </label>
                <p class="mt-2 text-xs text-ink-muted">JPG, PNG or WebP, up to 5 MB. A square or landscape photo works best.</p>
                @error('image')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </section>

            <div class="card flex flex-col gap-2 p-4">
                <button type="submit" class="btn-primary w-full">{{ $editing ? 'Save changes' : 'Add product' }}</button>
                <a href="{{ route('dashboard.product') }}" class="btn-ghost w-full">Cancel</a>
            </div>
        </aside>
    </form>
</x-layouts.dashboard>
