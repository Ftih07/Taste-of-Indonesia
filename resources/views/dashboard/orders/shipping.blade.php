<x-layouts.dashboard title="Delivery & pickup">
    @php
        $types = [
            'flat' => ['Flat fee', 'One price for every delivery.', 'fa-equals'],
            'per_km' => ['Per distance', 'Charge for every step of distance.', 'fa-route'],
            'flat_plus_per_km' => ['Flat + distance', 'A base fee plus a charge per distance.', 'fa-layer-group'],
        ];
    @endphp

    <x-dashboard.header title="Delivery & pickup" subtitle="Choose how customers get their order and what delivery costs." />

    <form method="POST" action="{{ route('dashboard.orders.shipping.update') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start"
          x-data="{
              delivery: @js((bool) old('supports_delivery', $business->supports_delivery)),
              pickup: @js((bool) old('supports_pickup', $business->supports_pickup)),
              type: @js(old('shipping_type', $business->shipping_type?->value ?? 'flat')),
              flat: @js((string) old('flat_rate', $business->flat_rate)),
              rate: @js((string) old('per_km_rate', $business->per_km_rate)),
              unit: @js((string) old('per_km_unit', $business->per_km_unit ?: 1)),
              km: 5,
              money(value) { return 'A$' + (Math.round(value * 100) / 100).toFixed(2) },
              get example() {
                  const units = Math.ceil(this.km / Math.max(Number(this.unit) || 1, 0.01));
                  const perKm = (Number(this.rate) || 0) * units;
                  const flat = Number(this.flat) || 0;
                  return this.type === 'flat' ? flat : (this.type === 'per_km' ? perKm : flat + perKm);
              },
          }">
        @csrf
        @method('PATCH')

        <div class="space-y-6">
            @if ($errors->any())
                <div class="rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                    <p class="font-semibold">Please check the highlighted fields.</p>
                </div>
            @endif

            <section class="card p-6">
                <h2 class="text-xl font-bold">How customers get their order</h2>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ([['supports_pickup', 'pickup', 'Pickup', 'Customers collect from your store.', 'fa-store'], ['supports_delivery', 'delivery', 'Delivery', 'You or a courier bring it to them.', 'fa-truck']] as [$name, $model, $label, $hint, $icon])
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border-2 p-4 transition" :class="{{ $model }} ? 'border-brand-500 bg-brand-50' : 'border-ink/10 hover:border-ink/20'">
                            <input type="checkbox" name="{{ $name }}" value="1" x-model="{{ $model }}" class="mt-1 rounded border-ink/20 text-brand-500 focus:ring-brand-500">
                            <span>
                                <span class="flex items-center gap-2 font-semibold"><i class="fa-solid {{ $icon }} text-brand-500"></i>{{ $label }}</span>
                                <span class="mt-0.5 block text-sm text-ink-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p x-show="!delivery && !pickup" x-cloak class="mt-3 text-sm text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>With both switched off, customers can't order online.</p>
            </section>

            <section class="card space-y-6 p-6" x-show="delivery" x-transition>
                <div>
                    <h2 class="text-xl font-bold">Delivery fee</h2>
                    <p class="mt-1 text-sm text-ink-muted">Distance is the driving distance from your store to the customer.</p>
                </div>

                <fieldset>
                    <legend class="sr-only">Fee type</legend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach ($types as $value => [$label, $hint, $icon])
                            <label class="flex cursor-pointer flex-col rounded-2xl border-2 p-4 transition" :class="type === @js($value) ? 'border-brand-500 bg-brand-50' : 'border-ink/10 hover:border-ink/20'">
                                <input type="radio" name="shipping_type" value="{{ $value }}" x-model="type" class="sr-only">
                                <span class="flex items-center gap-2 font-semibold"><i class="fa-solid {{ $icon }} text-brand-500"></i>{{ $label }}</span>
                                <span class="mt-1 text-xs text-ink-muted">{{ $hint }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('shipping_type')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div x-show="type !== 'per_km'">
                        <label for="flat_rate" class="block text-sm font-medium">Flat fee</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-ink-muted">A$</span>
                            <input id="flat_rate" type="number" name="flat_rate" x-model="flat" min="0" step="0.01" class="input pl-10" placeholder="0.00">
                        </div>
                        @error('flat_rate')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="type !== 'flat'">
                        <label for="per_km_rate" class="block text-sm font-medium">Price per step</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-ink-muted">A$</span>
                            <input id="per_km_rate" type="number" name="per_km_rate" x-model="rate" min="0" step="0.01" class="input pl-10" placeholder="0.00">
                        </div>
                        @error('per_km_rate')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="type !== 'flat'">
                        <label for="per_km_unit" class="block text-sm font-medium">Step size</label>
                        <div class="relative mt-1.5">
                            <input id="per_km_unit" type="number" name="per_km_unit" x-model="unit" min="1" step="0.5" class="input pr-10" placeholder="1">
                            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-ink-muted">km</span>
                        </div>
                        @error('per_km_unit')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p x-show="type !== 'flat'" class="text-xs text-ink-muted">Every started step counts: with a 2 km step, a 5 km trip is 3 steps.</p>

                <div class="rounded-2xl bg-sand p-4">
                    <label for="example-km" class="flex items-center justify-between text-sm font-medium">
                        <span>Example: a <span x-text="km"></span> km delivery costs</span>
                        <span class="font-display text-xl font-bold text-brand-600" x-text="money(example)"></span>
                    </label>
                    <input id="example-km" type="range" min="1" max="30" x-model.number="km" class="mt-3 w-full accent-brand-500">
                </div>
            </section>

            <section class="card p-6" x-show="delivery" x-transition>
                <h2 class="text-xl font-bold">Weight surcharge</h2>
                <p class="mt-1 text-sm text-ink-muted">Optional. Added on top of the delivery fee for heavy orders, using the weight you enter on each product.</p>
                <div class="mt-4 max-w-xs">
                    <label for="price_per_kg" class="block text-sm font-medium">Price per kg</label>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-ink-muted">A$</span>
                        <input id="price_per_kg" type="number" name="price_per_kg" value="{{ old('price_per_kg', $business->price_per_kg) }}" min="0" step="0.01" class="input pl-10" placeholder="0.00">
                    </div>
                    <p class="mt-1.5 text-xs text-ink-muted">Leave empty or 0 to turn it off.</p>
                    @error('price_per_kg')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </section>

        </div>

        <aside class="space-y-4 lg:sticky lg:top-8">
            <div class="card p-6 text-sm">
                <h2 class="text-lg font-bold">Who delivers?</h2>
                <p class="mt-2 text-ink-muted">You choose for each order when you accept it: deliver it yourself, or ask for a Taste of Indonesia courier.</p>
            </div>
            <button type="submit" class="btn-primary w-full">Save settings</button>
        </aside>
    </form>
</x-layouts.dashboard>
