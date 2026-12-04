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
    <div class="-mb-24 bg-[#fff8f1] pb-24">
        <div class="mx-auto max-w-3xl px-4 py-12">
            <header class="text-center">
                <h1 class="text-5xl font-bold">Checkout</h1>
                <span class="mx-auto mt-4 block h-1 w-20 rounded-full bg-brand-500"></span>
                <p class="mt-4 text-ink-soft">Complete your order and enjoy authentic Indonesian cuisine</p>
            </header>

            <form method="POST" action="{{ route('checkout.process') }}" class="card mt-10 overflow-hidden"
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

                <div class="bg-gradient-to-r from-[#ff6b35] to-[#f7931e] px-6 py-6 text-center text-white">
                    <p class="font-semibold">Order Details</p>
                    <p class="text-sm text-white/85">Please review your information</p>
                </div>

                <div class="space-y-10 p-6 sm:p-12">
                    @if ($errors->any())
                        <div class="rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                            <p class="font-semibold">We couldn't place your order:</p>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach ($errors->all() as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <x-checkout.section icon="fa-user" title="Customer Information">
                        <div class="rounded-xl border border-[#ffe4d6] bg-[#fffaf7] px-4 py-2.5">
                            <p class="text-xs text-ink-muted">Recipient Name</p>
                            <p>{{ auth()->user()->name }}</p>
                        </div>
                    </x-checkout.section>

                    @if ($business->supports_delivery || $business->supports_pickup)
                        <x-checkout.section icon="fa-truck-fast" title="Delivery Options">
                            <div class="grid gap-4 sm:grid-cols-2" role="radiogroup" aria-label="Delivery options">
                                @foreach (array_filter([
                                    $business->supports_delivery ? ['delivery', 'fa-motorcycle', 'Home Delivery', 'Delivered to your address'] : null,
                                    $business->supports_pickup ? ['pickup', 'fa-store', 'Restaurant Pickup', 'Pick up at '.$business->name] : null,
                                ]) as [$value, $icon, $label, $text])
                                    <label class="cursor-pointer rounded-2xl border-2 p-5 text-center transition"
                                           :class="option === '{{ $value }}' ? 'border-[#ffcdb4] bg-gradient-to-br from-[#fff3ea] to-[#ffe4d6]' : 'border-[#ffe4d6] bg-white hover:border-[#ffcdb4]'">
                                        <input type="radio" value="{{ $value }}" x-model="option" class="sr-only">
                                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-[#fff3ea] text-brand-500"><i class="fa-solid {{ $icon }}"></i></span>
                                        <span class="mt-3 block font-bold">{{ $label }}</span>
                                        <span class="mt-1 block text-sm text-ink-muted">{{ $text }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </x-checkout.section>
                    @endif

                    @if ($business->supports_delivery)
                        <x-checkout.section icon="fa-location-dot" title="Delivery Address" x-show="option === 'delivery'">
                            <label class="block">
                                <span class="sr-only">Delivery Address</span>
                                <input x-ref="address" type="text" name="shipping_address" value="{{ old('shipping_address') }}" placeholder="Delivery Address"
                                       :required="option === 'delivery'" class="input rounded-xl border-[#ffe4d6] bg-[#fffaf7] py-3">
                            </label>
                            <div x-ref="map" class="h-72 overflow-hidden rounded-2xl border border-[#ffe4d6] bg-sand"></div>
                            <p x-show="!mapsReady" class="text-sm text-ink-muted">Loading the map…</p>
                            <p class="flex items-start gap-2 rounded-xl bg-sky-100 px-4 py-3 text-sm text-sky-900">
                                <i class="fa-solid fa-circle-info mt-0.5"></i>If the address is not found, you can drag the pin on the map to set the exact location.
                            </p>
                            <div class="flex items-start gap-3 rounded-2xl border border-[#ffe4d6] bg-[#fffaf7] px-4 py-4" aria-live="polite">
                                <i class="fa-solid fa-calculator mt-1 text-brand-500"></i>
                                <div>
                                    <p class="font-bold">Shipping Cost &amp; ETA</p>
                                    <p x-show="!quote && !quoteError && !quoting" class="text-ink-soft">Select delivery address to calculate</p>
                                    <p x-show="quoting" class="text-ink-soft">Calculating…</p>
                                    <p x-show="quoteError" x-text="quoteError" class="text-red-700"></p>
                                    <p x-show="quote && !quoteError">
                                        <span class="font-semibold text-emerald-700" x-text="money(quote?.delivery_fee)"></span>
                                        <span class="text-sm text-ink-muted" x-text="quote ? '(' + quote.distance_km + ' km' + (eta ? ', ETA: ' + eta : '') + ')' : ''"></span>
                                    </p>
                                </div>
                            </div>
                        </x-checkout.section>
                    @endif

                    @if ($business->supports_pickup)
                        <x-checkout.section icon="fa-store" title="Pickup Location" x-show="option === 'pickup'" x-cloak>
                            @if ($business->is_virtual)
                                <label class="block">
                                    <span class="sr-only">Pickup location</span>
                                    <select name="pickup_business_id" x-model.number="pickupId" :required="option === 'pickup'" class="input rounded-xl border-[#ffe4d6] bg-[#fffaf7] py-3">
                                        <option value="">-- Select Pickup Location --</option>
                                        <template x-for="location in pickupLocations" :key="location.id">
                                            <option :value="location.id" x-text="location.name + ' - ' + location.address"></option>
                                        </template>
                                    </select>
                                </label>
                            @endif
                            <div class="rounded-2xl border border-[#ffe4d6] bg-[#fffaf7] p-4" x-show="pickupPlace">
                                <p class="font-bold" x-text="pickupPlace?.name"></p>
                                <p class="mt-1 text-sm text-ink-muted" x-text="pickupPlace?.address"></p>
                                <a :href="pickupPlace ? 'https://www.google.com/maps/dir/?api=1&destination=' + pickupPlace.lat + ',' + pickupPlace.lng : '#'"
                                   target="_blank" rel="noopener" class="btn-secondary mt-3 !py-1.5"><i class="fa-solid fa-diamond-turn-right"></i>Get directions</a>
                            </div>
                        </x-checkout.section>
                    @endif

                    <x-checkout.section icon="fa-note-sticky" title="Special Instructions">
                        <label class="block">
                            <span class="sr-only">Additional notes</span>
                            <textarea name="delivery_note" rows="3" maxlength="1000" placeholder="Additional Notes (Optional)"
                                      class="input rounded-xl border-[#ffe4d6] bg-[#fffaf7]">{{ old('delivery_note') }}</textarea>
                        </label>
                    </x-checkout.section>

                    <x-checkout.section icon="fa-receipt" title="Order Summary">
                        <div class="overflow-hidden rounded-2xl border border-[#ffe4d6]">
                            <ul class="divide-y divide-[#ffe4d6]">
                                @foreach ($cart->items as $item)
                                    <li class="flex items-start gap-4 px-4 py-4">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#fff3ea] text-sm font-bold text-brand-600">{{ $loop->iteration }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-bold">{{ $item->product->name }}</p>
                                            <p class="text-xs text-ink-muted">Quantity: {{ $item->quantity }}</p>
                                            @foreach ($item->options ?? [] as $group)
                                                <p class="text-xs text-ink-muted">{{ $group['group_name'] ?? '' }}: {{ collect($group['selected'] ?? [])->pluck('name')->filter()->implode(', ') }}</p>
                                            @endforeach
                                            @if ($item->note)
                                                <p class="text-xs italic text-ink-muted">“{{ $item->note }}”</p>
                                            @endif
                                        </div>
                                        <span class="font-bold text-brand-600">A${{ number_format($item->total_price, 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <dl class="space-y-1.5 bg-[#fff8ef] px-4 py-4 text-sm">
                                <div class="flex justify-between"><dt class="font-semibold">Total Weight</dt><dd>{{ number_format($weight->actualKg, 2) }} kg</dd></div>
                                <div class="flex justify-between"><dt class="font-semibold">Total Volume</dt><dd>{{ number_format($weight->volumeCm3, 0) }} cm³</dd></div>
                                <template x-for="[label, key] in breakdown" :key="key">
                                    <div class="flex justify-between">
                                        <dt class="font-semibold" x-text="label"></dt>
                                        <dd x-text="row(key)"></dd>
                                    </div>
                                </template>
                            </dl>

                            <div class="flex items-center justify-between bg-gradient-to-r from-[#ff6b35] to-[#f7931e] px-4 py-4 font-bold text-white">
                                <span class="whitespace-nowrap">Grand Total</span>
                                <span x-text="totals ? money(totals.total) : '—'"></span>
                            </div>
                        </div>
                        <p class="text-xs text-ink-muted">The total includes a {{ '$'.number_format(config('marketplace.order_fee'), 2) }} service fee and the card processing fee. Your card is only charged once the store accepts the order.</p>
                    </x-checkout.section>

                    <div class="text-center">
                        <button type="submit" :disabled="!canPay || submitting"
                                class="inline-flex items-center gap-3 rounded-full bg-gradient-to-r from-[#ff6b35] to-[#f7931e] px-12 py-4 text-lg font-bold text-white shadow-lg transition hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-60">
                            <i class="fa-solid fa-credit-card"></i><span x-text="submitting ? 'Preparing payment…' : 'Pay with Stripe'"></span>
                        </button>
                        <p class="mt-3 text-xs text-ink-muted"><i class="fa-solid fa-shield-halved text-emerald-600"></i> Secure payment powered by Stripe</p>
                    </div>
                </div>
            </form>
        </div>
    </div>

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
                    breakdown: [['Subtotal', 'subtotal'], ['Delivery fee', 'delivery_fee'], ['Shipping (by weight)', 'shipping_cost'], ['Service fee', 'service_fee'], ['Card processing fee', 'card_fee']],

                    init() {
                        this.$watch('option', (value) => value === 'delivery' && this.loadMap());
                        if (this.option === 'delivery') this.loadMap();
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

                    // Subtotal and service fee don't depend on the address, so show them before a quote exists.
                    row(key) {
                        if (this.totals) return this.money(this.totals[key]);
                        return ['subtotal', 'service_fee'].includes(key) ? this.money(this.pickupTotals[key]) : '—';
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
                        this.marker.setPosition({ lat, lng });
                        this.map.setCenter({ lat, lng });
                        this.fetchQuote();
                    },

                    async fetchQuote() {
                        this.quoting = true;
                        this.quoteError = null;
                        this.eta = null;
                        try {
                            const { data } = await window.axios.post(@js(route('shipping.calculate')), {
                                business_id: this.businessId, shipping_lat: this.lat, shipping_lng: this.lng, delivery_option: 'delivery',
                            });
                            const tooFar = Object.values(this.maxDistances).filter((product) => product.max_distance && data.distance_km > product.max_distance);
                            this.quote = data;
                            if (tooFar.length) {
                                this.quoteError = 'Too far for: ' + tooFar.map((product) => `${product.name} (max ${product.max_distance} km)`).join(', ');
                            } else if (!this.isVirtual) {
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
