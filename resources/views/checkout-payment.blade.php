@php
    $rows = [
        ['fa-calculator', 'Subtotal', $order->subtotal],
        ['fa-truck-fast', 'Shipping Cost', $order->shipping_cost],
        ['fa-motorcycle', 'Delivery Fee', $order->delivery_fee],
        ['fa-bell-concierge', 'Service Fee', $order->order_fee],
        ['fa-credit-card', 'Card processing fee', $order->gross_price - $order->total_price],
    ];
@endphp

<x-layouts.public title="Secure Payment">
    <div class="-mb-24 bg-gradient-to-br from-[#fff5e6] to-[#fff8f0] pb-24">
        <div class="mx-auto max-w-5xl px-4 py-12">
            <header class="text-center">
                <h1 class="text-5xl font-bold">Secure Payment</h1>
                <span class="mx-auto mt-4 block h-1 w-24 rounded-full bg-gradient-to-r from-[#ff6b35] to-[#f7931e]"></span>
                <p class="mt-4 text-ink-soft">Complete your payment to enjoy authentic Indonesian cuisine</p>
                <p class="mt-3 text-sm text-ink-muted"><i class="fa-solid fa-shield-halved text-emerald-600"></i> Secured by <strong>Stripe</strong> • SSL Encrypted</p>
            </header>

            <div class="mt-10 grid overflow-hidden rounded-[20px] bg-white shadow-xl lg:grid-cols-12">
                {{-- Order summary --}}
                <section class="border-b border-[#ffe4d6] bg-gradient-to-br from-[#fff8f5] to-[#fff5e6] p-6 lg:col-span-5 lg:border-b-0 lg:border-r lg:p-8">
                    <div class="flex items-center gap-4">
                        <span class="grid h-12 w-12 place-items-center rounded-full bg-gradient-to-br from-[#ff6b35] to-[#f7931e] text-white"><i class="fa-solid fa-receipt"></i></span>
                        <div>
                            <h2 class="font-sans text-lg font-bold">Order Summary</h2>
                            <p class="text-sm text-ink-muted">Review your delicious order</p>
                        </div>
                    </div>

                    <ul class="mt-6 space-y-3">
                        @foreach ($order->items as $item)
                            <li class="flex items-start justify-between gap-3 rounded-xl bg-[#ffebd6]/30 p-3">
                                <div class="min-w-0">
                                    <p class="flex items-center gap-2 font-bold">
                                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-white text-sm text-brand-500">{{ $item->quantity }}</span>
                                        {{ $item->product->name }}
                                    </p>
                                    <p class="ml-9 text-xs text-ink-muted">{{ $item->quantity }} × A${{ number_format($item->unit_price, 2) }}</p>
                                    @foreach ($item->options_for_view as $group)
                                        <p class="ml-9 text-xs text-ink-muted">{{ $group['group_name'] }}: {{ collect($group['items'])->pluck('name')->implode(', ') }}</p>
                                    @endforeach
                                </div>
                                <span class="font-bold text-brand-500">A${{ number_format($item->total_price, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-6 divide-y divide-[#ffe4d6] border-y border-[#ffe4d6] text-sm">
                        @foreach ($rows as [$icon, $label, $amount])
                            <div class="flex justify-between py-2">
                                <dt class="text-ink-muted"><i class="fa-solid {{ $icon }} mr-2 w-4"></i>{{ $label }}</dt>
                                <dd class="font-semibold">A${{ number_format($amount, 2) }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-4 flex items-center justify-between rounded-xl bg-gradient-to-br from-[#ff6b35] to-[#f7931e] px-4 py-3 text-white">
                        <span class="font-bold"><i class="fa-solid fa-credit-card mr-2"></i>Total to Pay</span>
                        <span class="text-xl font-bold">A${{ number_format($order->gross_price, 2) }}</span>
                    </div>

                    <div class="mt-6 text-center text-sm text-ink-muted">
                        <p><i class="fa-solid fa-lock mr-1 text-emerald-600"></i>256-bit SSL Encryption</p>
                        <p class="mt-2 space-x-2 text-2xl" aria-label="Accepted cards and wallets">
                            <i class="fa-brands fa-cc-visa text-[#1a1f71]"></i>
                            <i class="fa-brands fa-cc-mastercard text-[#eb001b]"></i>
                            <i class="fa-brands fa-cc-amex text-[#006fcf]"></i>
                            <i class="fa-brands fa-apple-pay text-black"></i>
                            <i class="fa-brands fa-google-pay text-[#4285f4]"></i>
                        </p>
                    </div>
                </section>

                {{-- Payment --}}
                <section class="p-6 lg:col-span-7 lg:p-10" x-data="stripePayment(@js([
                    'key' => config('services.stripe.key'),
                    'clientSecret' => $clientSecret,
                    'returnUrl' => route('order.success', $order),
                ]))">
                    <div class="flex items-center gap-4">
                        <span class="grid h-12 w-12 place-items-center rounded-full bg-gradient-to-br from-[#28a745] to-[#20c997] text-white"><i class="fa-solid fa-credit-card"></i></span>
                        <div>
                            <h2 class="font-sans text-lg font-bold">Payment Details</h2>
                            <p class="text-sm text-ink-muted">Enter your payment information securely</p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center gap-4 rounded-xl bg-gradient-to-br from-[#e8f5e8] to-[#d4edda] p-4">
                        <i class="fa-solid fa-shield text-xl text-[#28a745]"></i>
                        <div>
                            <p class="font-bold text-[#28a745]">Secure Payment</p>
                            <p class="text-sm text-ink-muted">Your payment information is encrypted and secure. We never store your card details.</p>
                        </div>
                    </div>

                    <p x-show="error" x-cloak x-text="error" role="alert" class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200"></p>

                    <p class="mt-6 font-semibold"><i class="fa-solid fa-credit-card mr-2 text-[#28a745]"></i>Payment Information</p>
                    <div class="mt-3 min-h-[200px] rounded-xl border-2 border-[#e8f5e8] bg-[#fafffe] p-5 transition focus-within:border-[#28a745]">
                        <div x-ref="element"></div>
                        <p x-show="!ready && !error" class="text-sm text-ink-muted">Loading the payment form…</p>
                    </div>

                    <button type="button" @click="pay" :disabled="!ready || paying"
                            class="mt-6 flex min-h-[60px] w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-[#28a745] to-[#20c997] text-lg font-bold text-white shadow-[0_4px_15px_rgba(40,167,69,0.3)] transition hover:brightness-105 disabled:cursor-not-allowed disabled:opacity-60">
                        <template x-if="!paying"><span><i class="fa-solid fa-lock mr-2"></i>Pay A${{ number_format($order->gross_price, 2) }}</span></template>
                        <template x-if="paying"><span><i class="fa-solid fa-spinner fa-spin mr-2"></i>Processing Payment...</span></template>
                    </button>

                    <p class="mt-4 text-center text-xs text-ink-muted">Your card is authorised now and only charged once {{ $order->business->name }} accepts the order.</p>

                    <p class="mt-4 text-center">
                        <span class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs text-ink-muted">
                            Powered by <i class="fa-brands fa-stripe text-2xl text-[#635bff]" aria-label="Stripe"></i>
                        </span>
                    </p>
                </section>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://js.stripe.com/v3/"></script>
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('stripePayment', ({ key, clientSecret, returnUrl }) => ({
                    ready: false,
                    paying: false,
                    error: null,

                    init() {
                        if (typeof Stripe === 'undefined' || !key) {
                            this.error = 'Online payment is not available right now. Please try again later.';
                            return;
                        }
                        this.stripe = Stripe(key);
                        this.elements = this.stripe.elements({
                            clientSecret,
                            appearance: {
                                theme: 'stripe',
                                variables: {
                                    colorPrimary: '#28a745', colorBackground: '#fafffe', colorText: '#30313d', colorDanger: '#dc3545',
                                    fontFamily: 'Poppins, system-ui, sans-serif', borderRadius: '8px',
                                },
                            },
                        });
                        const element = this.elements.create('payment');
                        element.on('ready', () => (this.ready = true));
                        element.on('loaderror', (event) => (this.error = event.error?.message ?? 'The payment form could not be loaded. Please refresh the page.'));
                        element.mount(this.$refs.element);
                    },

                    async pay() {
                        this.error = null;
                        this.paying = true;
                        try {
                            const { error } = await this.stripe.confirmPayment({ elements: this.elements, confirmParams: { return_url: returnUrl } });
                            // confirmPayment only returns when it fails; on success Stripe redirects to the success page.
                            if (error) this.error = error.message;
                        } catch (e) {
                            this.error = 'An unexpected error occurred. Please try again.';
                        }
                        this.paying = false;
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.public>
