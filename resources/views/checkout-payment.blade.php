@php
    $rows = [
        'Subtotal' => $order->subtotal,
        'Delivery fee' => $order->delivery_fee,
        'Shipping (by weight)' => $order->shipping_cost,
        'Service fee' => $order->order_fee,
        'Card processing fee' => $order->gross_price - $order->total_price,
    ];
@endphp

<x-layouts.public title="Payment">
    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="text-4xl font-bold">Payment</h1>
        <p class="mt-2 text-ink-muted">Order <span class="font-medium text-ink">#{{ $order->order_number }}</span> from {{ $order->business->name }}</p>

        <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start">
            <div class="card p-6" x-data="stripePayment(@js([
                'key' => config('services.stripe.key'),
                'clientSecret' => $clientSecret,
                'returnUrl' => route('order.success', $order),
            ]))">
                <h2 class="text-xl font-bold">Card details</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    <i class="fa-solid fa-lock mr-1 text-emerald-600"></i>Your card is handled by Stripe. We never see or store your card number.
                </p>

                <p x-show="error" x-cloak x-text="error" role="alert" class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200"></p>

                <div class="mt-6 min-h-[12rem]">
                    <div x-ref="element"></div>
                    <p x-show="!ready && !error" class="text-sm text-ink-muted"><i class="fa-solid fa-spinner fa-spin mr-1"></i>Loading the payment form…</p>
                </div>

                <button type="button" @click="pay" :disabled="!ready || paying" class="btn-primary mt-6 w-full !py-3 text-base">
                    <template x-if="!paying"><span><i class="fa-solid fa-lock mr-2"></i>Pay A${{ number_format($order->gross_price, 2) }}</span></template>
                    <template x-if="paying"><span><i class="fa-solid fa-spinner fa-spin mr-2"></i>Processing…</span></template>
                </button>
                <p class="mt-3 text-center text-xs text-ink-muted">
                    Your card is authorised now and only charged once {{ $order->business->name }} accepts the order.
                    By paying you agree to the <a href="{{ route('legal.terms') }}" target="_blank" class="font-medium text-brand-600 underline">terms</a> and <a href="{{ route('legal.refunds') }}" target="_blank" class="font-medium text-brand-600 underline">refund policy</a>.
                </p>
                <p class="mt-4 flex items-center justify-center gap-3 text-2xl text-ink-muted" aria-label="Accepted cards and wallets">
                    <i class="fa-brands fa-cc-visa"></i><i class="fa-brands fa-cc-mastercard"></i><i class="fa-brands fa-cc-amex"></i>
                    <i class="fa-brands fa-apple-pay"></i><i class="fa-brands fa-google-pay"></i><i class="fa-brands fa-stripe text-3xl"></i>
                </p>
            </div>

            <aside class="card p-6 lg:sticky lg:top-24">
                <h2 class="text-xl font-bold">Order summary</h2>
                <ul class="mt-4 divide-y divide-ink/5">
                    @foreach ($order->items as $item)
                        <li class="flex gap-3 py-3">
                            <span class="badge h-fit bg-sand text-ink">{{ $item->quantity }}×</span>
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-medium">{{ $item->product->name }}</p>
                                @foreach ($item->options_for_view as $group)
                                    <p class="text-xs text-ink-muted">{{ $group['group_name'] }}: {{ collect($group['items'])->pluck('name')->implode(', ') }}</p>
                                @endforeach
                            </div>
                            <span class="text-sm font-semibold">A${{ number_format($item->total_price, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-2 border-t border-ink/5 pt-4 text-sm">
                    @foreach ($rows as $label => $amount)
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ $label }}</dt><dd>A${{ number_format($amount, 2) }}</dd></div>
                    @endforeach
                </dl>
                <div class="mt-4 flex items-baseline justify-between border-t border-ink/5 pt-4">
                    <span class="font-semibold">Total</span>
                    <span class="font-display text-2xl font-bold">A${{ number_format($order->gross_price, 2) }}</span>
                </div>
            </aside>
        </div>
    </section>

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
                                    colorPrimary: '#ff8243', colorText: '#0d0d25', colorDanger: '#dc2626',
                                    fontFamily: 'Poppins, system-ui, sans-serif', borderRadius: '12px',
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
