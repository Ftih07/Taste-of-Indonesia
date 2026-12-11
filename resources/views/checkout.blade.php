@php
    $defaultOption = $business->supports_delivery ? 'delivery' : 'pickup';
    $center = $business->is_virtual || ! $business->latitude
        ? ['lat' => -37.8136, 'lng' => 144.9631] // Melbourne CBD for stores without a location
        : ['lat' => (float) $business->latitude, 'lng' => (float) $business->longitude];
    $pickupLocations = $business->is_virtual
        ? $business->pickupLocations->map(fn ($location) => [
            'id' => $location->id, 'name' => $location->name, 'address' => $location->address,
            'lat' => (float) $location->latitude, 'lng' => (float) $location->longitude,
        ])->values()
        : collect();
@endphp

<x-layouts.public title="Checkout">
    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <a href="{{ route('business.show', $business->slug) }}" class="text-sm font-medium text-ink-muted hover:text-ink"><i class="fa-solid fa-arrow-left mr-1"></i>Back to {{ $business->name }}</a>
        <h1 class="mt-3 text-4xl font-bold">Checkout</h1>
        <p class="mt-2 text-ink-muted">Ordering from <span class="font-medium text-ink">{{ $business->name }}</span></p>

        <form method="POST" action="{{ route('checkout.process') }}" class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start"
              x-data="checkoutForm(@js([
                  'option' => old('delivery_option', $defaultOption),
                  'businessId' => $business->id,
                  'center' => $center,
                  'pickupTotals' => $pickupTotals,
                  'pickupLocations' => $pickupLocations,
                  'isVirtual' => (bool) $business->is_virtual,
                  'maxDistances' => $maxDistances,
                  'mapsKey' => config('services.google_maps.key'),
              ]))"
              @submit="submitting = true">
            @csrf
            <input type="hidden" name="business_id" value="{{ $business->id }}">
            <input type="hidden" name="delivery_option" :value="option">
            <input type="hidden" name="shipping_lat" :value="option === 'delivery' ? lat : ''">
            <input type="hidden" name="shipping_lng" :value="option === 'delivery' ? lng : ''">
            <input type="hidden" name="voucher_code" :value="voucher ? voucher.code : ''">

            <div class="space-y-6">
                @if ($errors->any())
                    <div class="rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                        <p class="font-semibold">We couldn't place your order:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <x-checkout.section step="1" title="How do you want it?">
                    <p class="text-sm text-ink-muted">Ordering as <span class="font-medium text-ink">{{ auth()->user()->name }}</span></p>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Delivery options">
                        @foreach (array_filter([
                            $business->supports_delivery ? ['delivery', 'fa-motorcycle', 'Delivery', 'Delivered to your address'] : null,
                            $business->supports_pickup ? ['pickup', 'fa-store', 'Pickup', 'Collect it from the store'] : null,
                        ]) as [$value, $icon, $label, $text])
                            <label class="flex cursor-pointer items-center gap-4 rounded-2xl border-2 p-4 transition"
                                   :class="option === '{{ $value }}' ? 'border-brand-500 bg-brand-50' : 'border-ink/10 hover:border-ink/20'">
                                <input type="radio" value="{{ $value }}" x-model="option" class="sr-only">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white text-brand-500 shadow-sm"><i class="fa-solid {{ $icon }}"></i></span>
                                <span>
                                    <span class="block font-semibold">{{ $label }}</span>
                                    <span class="block text-sm text-ink-muted">{{ $text }}</span>
                                </span>
                                <i class="fa-solid fa-circle-check ml-auto text-brand-500" x-show="option === '{{ $value }}'"></i>
                            </label>
                        @endforeach
                    </div>
                </x-checkout.section>

                @if ($business->supports_delivery)
                    <x-checkout.section step="2" title="Delivery address" x-show="option === 'delivery'">
                        @if (config('services.google_maps.key'))
                            <label class="block">
                                <span class="sr-only">Delivery address</span>
                                <input x-ref="address" type="text" name="shipping_address" value="{{ old('shipping_address') }}" placeholder="Start typing your address"
                                       :required="option === 'delivery'" class="input">
                            </label>
                            <div x-ref="map" class="mt-4 h-72 overflow-hidden rounded-2xl bg-sand"></div>
                            <p x-show="!mapsReady" class="mt-2 text-sm text-ink-muted">Loading the map…</p>
                            <p class="mt-3 text-sm text-ink-muted"><i class="fa-solid fa-circle-info mr-1"></i>Can't find your address? Drag the pin to the exact spot.</p>
                        @else
                            {{-- No Maps key (demo installs): street address + suburb, distance estimated on the server. --}}
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="block">
                                    <span class="text-sm font-medium">Street address</span>
                                    <input x-ref="street" type="text" value="{{ old('shipping_address') }}" placeholder="e.g. 12 Smith St" x-on:input="composeAddress()"
                                           :required="option === 'delivery'" class="input mt-1.5">
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium">Suburb</span>
                                    <select x-ref="suburb" class="input mt-1.5" x-on:change="pickSuburb()" :required="option === 'delivery'">
                                        <option value="">Choose a suburb</option>
                                        @foreach (config('marketplace.fallback_suburbs') as $suburb => [$lat, $lng])
                                            <option value="{{ $suburb }}" data-lat="{{ $lat }}" data-lng="{{ $lng }}">{{ $suburb }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </div>
                            <input type="hidden" name="shipping_address" x-ref="address">
                            <p class="mt-3 text-sm text-ink-muted"><i class="fa-solid fa-circle-info mr-1"></i>Map search isn't switched on for this site, so the delivery fee is estimated from your suburb.</p>
                        @endif

                        <div class="mt-4 flex items-center gap-3 rounded-2xl bg-sand px-4 py-3 text-sm" aria-live="polite">
                            <i class="fa-solid fa-truck-fast text-brand-500"></i>
                            <span x-show="!quote && !quoteError && !quoting" class="text-ink-muted">Pick an address to see the delivery fee.</span>
                            <span x-show="quoting" class="text-ink-muted">Calculating…</span>
                            <span x-show="quoteError" x-text="quoteError" class="text-red-700"></span>
                            <span x-show="quote && !quoteError">
                                Delivery fee <span class="font-semibold" x-text="money(quote?.delivery_fee)"></span>
                                <span class="text-ink-muted" x-text="quote ? '· ' + quote.distance_km + ' km' + (eta ? ' · about ' + eta : '') : ''"></span>
                            </span>
                        </div>
                    </x-checkout.section>
                @endif

                @if ($business->supports_pickup)
                    <x-checkout.section step="2" title="Pickup location" x-show="option === 'pickup'" x-cloak>
                        @if ($business->is_virtual)
                            <label class="block">
                                <span class="sr-only">Pickup location</span>
                                <select name="pickup_business_id" x-model.number="pickupId" :required="option === 'pickup'" class="input">
                                    <option value="">Choose where to collect your order</option>
                                    <template x-for="location in pickupLocations" :key="location.id">
                                        <option :value="location.id" x-text="location.name + ' — ' + location.address"></option>
                                    </template>
                                </select>
                            </label>
                        @endif
                        <div class="flex items-start gap-4 rounded-2xl bg-sand p-4" :class="{ 'mt-4': isVirtual }" x-show="pickupPlace">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white text-brand-500"><i class="fa-solid fa-location-dot"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold" x-text="pickupPlace?.name"></p>
                                <p class="text-sm text-ink-muted" x-text="pickupPlace?.address"></p>
                            </div>
                            <a :href="pickupPlace ? 'https://www.google.com/maps/dir/?api=1&destination=' + pickupPlace.lat + ',' + pickupPlace.lng : '#'"
                               target="_blank" rel="noopener" class="btn-secondary shrink-0 !px-4 !py-1.5 text-xs"><i class="fa-solid fa-diamond-turn-right"></i>Directions</a>
                        </div>
                    </x-checkout.section>
                @endif

                <x-checkout.section step="3" title="Notes for the store">
                    <label class="block">
                        <span class="sr-only">Notes</span>
                        <textarea name="delivery_note" rows="3" maxlength="1000" placeholder="Allergies, gate code, where to leave it… (optional)" class="input">{{ old('delivery_note') }}</textarea>
                    </label>
                </x-checkout.section>
            </div>

            {{-- Summary --}}
            <aside class="card p-6 lg:sticky lg:top-24">
                <h2 class="text-xl font-bold">Your order</h2>
                <ul class="mt-4 divide-y divide-ink/5">
                    @foreach ($cart->items as $item)
                        <li class="flex gap-3 py-3">
                            <span class="badge h-fit bg-sand text-ink">{{ $item->quantity }}×</span>
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-medium">{{ $item->product->name }}</p>
                                @foreach ($item->options ?? [] as $group)
                                    <p class="text-xs text-ink-muted">{{ $group['group_name'] ?? '' }}: {{ collect($group['selected'] ?? [])->pluck('name')->filter()->implode(', ') }}</p>
                                @endforeach
                                @if ($item->note)
                                    <p class="text-xs italic text-ink-muted">“{{ $item->note }}”</p>
                                @endif
                            </div>
                            <span class="text-sm font-semibold">A${{ number_format($item->total_price, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                {{-- Voucher: checked on the server, the totals below include it. --}}
                <div class="border-t border-ink/5 py-4">
                    <template x-if="!voucher">
                        <div>
                            <label for="voucher-code" class="text-sm font-semibold">Voucher code</label>
                            <div class="mt-1.5 flex gap-2">
                                <input id="voucher-code" type="text" x-model="voucherInput" x-on:input="voucherError = null" x-on:keydown.enter.prevent="applyVoucher()"
                                       placeholder="e.g. SELAMATDATANG" maxlength="50" autocomplete="off" class="input uppercase">
                                <button type="button" class="btn-secondary shrink-0 !px-4" x-on:click="applyVoucher()" :disabled="!voucherInput.trim() || voucherLoading">
                                    <span x-text="voucherLoading ? '…' : 'Apply'"></span>
                                </button>
                            </div>
                            <p x-show="voucherError" x-text="voucherError" class="mt-2 text-sm text-red-600" role="alert"></p>
                        </div>
                    </template>
                    <template x-if="voucher">
                        <div class="flex items-start gap-3 rounded-2xl bg-brand-50 px-4 py-3 text-sm">
                            <i class="fa-solid fa-ticket mt-0.5 text-brand-500"></i>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold"><span x-text="voucher.code"></span> · <span x-text="voucher.summary"></span></p>
                                <p class="text-ink-muted" x-text="voucher.name"></p>
                            </div>
                            <button type="button" class="text-ink-muted hover:text-ink" x-on:click="removeVoucher()" aria-label="Remove voucher"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </template>
                </div>

                <dl class="space-y-2 border-t border-ink/5 pt-4 text-sm">
                    <template x-for="[label, key] in breakdown" :key="key">
                        <div class="flex justify-between" x-show="key !== 'discount' || (totals ?? pickupTotals).discount > 0"
                             :class="key === 'discount' && 'text-brand-700'">
                            <dt :class="key !== 'discount' && 'text-ink-muted'" x-text="key === 'discount' ? 'Voucher ' + (voucher?.code ?? '') : label"></dt>
                            <dd x-text="row(key)"></dd>
                        </div>
                    </template>
                    <div class="flex justify-between text-xs text-ink-muted">
                        <dt>Parcel</dt>
                        <dd>{{ number_format($weight->actualKg, 2) }} kg · {{ number_format($weight->volumeCm3, 0) }} cm³</dd>
                    </div>
                </dl>

                <div class="mt-4 flex items-baseline justify-between border-t border-ink/5 pt-4">
                    <span class="font-semibold">Total</span>
                    <span class="font-display text-2xl font-bold" x-text="totals ? money(totals.total) : '—'"></span>
                </div>

                <button type="submit" :disabled="!canPay || submitting" class="btn-primary mt-6 w-full !py-3 text-base">
                    <i class="fa-solid fa-lock"></i><span x-text="submitting ? 'Preparing payment…' : (totals ? 'Continue to payment' : 'Choose an address first')"></span>
                </button>
                <p class="mt-3 text-center text-xs text-ink-muted">
                    Paid securely with Stripe. Your card is only charged once the store accepts the order.
                </p>
            </aside>
        </form>
    </section>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('checkoutForm', (config) => ({
                    ...config,
                    lat: null,
                    lng: null,
                    pickupId: @js(old('pickup_business_id') ? (int) old('pickup_business_id') : null),
                    quote: null,
                    quoteError: null,
                    quoting: false,
                    eta: null,
                    mapsReady: false,
                    submitting: false,
                    voucher: null,
                    voucherInput: @js(old('voucher_code', '')),
                    voucherError: null,
                    voucherLoading: false,
                    basePickupTotals: null,
                    breakdown: [['Subtotal', 'subtotal'], ['Voucher', 'discount'], ['Delivery fee', 'delivery_fee'], ['Shipping (by weight)', 'shipping_cost'], ['Service fee', 'service_fee'], ['Card processing fee', 'card_fee']],

                    init() {
                        this.basePickupTotals = this.pickupTotals;
                        if (this.voucherInput) this.applyVoucher(); // after a failed submit
                        if (!this.mapsKey) return; // suburb picker instead of the map
                        this.$watch('option', (value) => value === 'delivery' && this.loadMap());
                        if (this.option === 'delivery') this.loadMap();
                    },

                    pickSuburb() {
                        const option = this.$refs.suburb.selectedOptions[0];
                        this.composeAddress();
                        if (!option?.value) {
                            this.quote = null;
                            return;
                        }
                        this.setPoint(Number(option.dataset.lat), Number(option.dataset.lng));
                    },

                    composeAddress() {
                        this.$refs.address.value = [this.$refs.street.value.trim(), this.$refs.suburb.value].filter(Boolean).join(', ');
                    },

                    get pickupPlace() {
                        if (!this.isVirtual) {
                            return { name: @js($business->name), address: @js($business->address), lat: this.center.lat, lng: this.center.lng };
                        }
                        return this.pickupLocations.find((location) => location.id === this.pickupId) ?? null;
                    },

                    get totals() {
                        return this.option === 'pickup' ? this.pickupTotals : this.quote?.totals ?? null;
                    },

                    get canPay() {
                        if (this.option === 'pickup') return !this.isVirtual || Boolean(this.pickupId);
                        return this.quote !== null && this.quoteError === null;
                    },

                    money(value) {
                        return value === undefined || value === null ? '' : 'A$' + Number(value).toFixed(2);
                    },

                    // Subtotal, voucher and service fee don't depend on the address, so show them before a quote exists.
                    row(key) {
                        const totals = this.totals ?? (['subtotal', 'discount', 'service_fee'].includes(key) ? this.pickupTotals : null);
                        if (!totals) return '—';
                        return key === 'discount' ? '−' + this.money(totals.discount) : this.money(totals[key]);
                    },

                    async applyVoucher() {
                        const code = this.voucherInput.trim();
                        if (!code) return;
                        this.voucherLoading = true;
                        this.voucherError = null;
                        try {
                            const { data } = await window.axios.post(@js(route('checkout.voucher')), { business_id: this.businessId, voucher_code: code });
                            this.voucher = data.voucher;
                            this.pickupTotals = data.pickup_totals;
                            if (this.lat !== null) this.fetchQuote();
                        } catch (e) {
                            this.voucherError = e.response?.data?.error ?? e.response?.data?.message ?? 'That voucher could not be applied.';
                        } finally {
                            this.voucherLoading = false;
                        }
                    },

                    removeVoucher() {
                        this.voucher = null;
                        this.voucherInput = '';
                        this.pickupTotals = this.basePickupTotals;
                        if (this.lat !== null) this.fetchQuote();
                    },

                    loadMap() {
                        if (this.map || !this.$refs.map) return;
                        const callback = 'checkoutMapReady';
                        window[callback] = () => this.initMap();
                        const script = document.createElement('script');
                        script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(this.mapsKey ?? '')}&libraries=places&callback=${callback}`;
                        script.async = true;
                        document.head.appendChild(script);
                    },

                    initMap() {
                        this.mapsReady = true;
                        this.map = new google.maps.Map(this.$refs.map, { center: this.center, zoom: 13 });
                        this.marker = new google.maps.Marker({ map: this.map, draggable: true, position: this.center });
                        this.directions = new google.maps.DirectionsService();
                        this.route = new google.maps.DirectionsRenderer({ suppressMarkers: true, map: this.map });
                        const geocoder = new google.maps.Geocoder();
                        const autocomplete = new google.maps.places.Autocomplete(this.$refs.address);

                        autocomplete.addListener('place_changed', () => {
                            const place = autocomplete.getPlace();
                            if (!place.geometry) return;
                            this.setPoint(place.geometry.location.lat(), place.geometry.location.lng());
                        });

                        this.marker.addListener('dragend', (event) => {
                            const lat = event.latLng.lat();
                            const lng = event.latLng.lng();
                            geocoder.geocode({ location: { lat, lng } }, (results, status) => {
                                if (status === 'OK' && results[0]) this.$refs.address.value = results[0].formatted_address;
                            });
                            this.setPoint(lat, lng);
                        });
                    },

                    setPoint(lat, lng) {
                        this.lat = lat;
                        this.lng = lng;
                        this.marker?.setPosition({ lat, lng });
                        this.map?.setCenter({ lat, lng });
                        this.fetchQuote();
                    },

                    async fetchQuote() {
                        this.quoting = true;
                        this.quoteError = null;
                        this.eta = null;
                        try {
                            const { data } = await window.axios.post(@js(route('shipping.calculate')), {
                                business_id: this.businessId, shipping_lat: this.lat, shipping_lng: this.lng, delivery_option: 'delivery',
                                voucher_code: this.voucher?.code ?? null,
                            });
                            const tooFar = Object.values(this.maxDistances).filter((product) => product.max_distance && data.distance_km > product.max_distance);
                            this.quote = data;
                            if (tooFar.length) {
                                this.quoteError = 'Too far for: ' + tooFar.map((product) => `${product.name} (max ${product.max_distance} km)`).join(', ');
                            } else if (!this.isVirtual && this.directions) {
                                this.showRoute();
                            }
                        } catch (e) {
                            this.quote = null;
                            this.quoteError = e.response?.data?.error ?? 'Unable to calculate shipping cost.';
                        } finally {
                            this.quoting = false;
                        }
                    },

                    showRoute() {
                        this.directions.route({ origin: this.center, destination: { lat: this.lat, lng: this.lng }, travelMode: 'DRIVING' }, (response, status) => {
                            if (status !== 'OK') return;
                            this.route.setDirections(response);
                            this.eta = response.routes[0].legs[0].duration.text;
                        });
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.public>
