@use('App\Enums\PayoutStatus')
<x-layouts.dashboard title="Payouts">
    @php
        $owed = $balance->owed();
        $tiles = [
            ['Owed to you', 'A$'.number_format(max(0, $owed), 2), 'From delivered and collected orders, not yet transferred.', 'fa-wallet', 'bg-emerald-50 text-emerald-600'],
            ['On the way', 'A$'.number_format($balance->upcoming, 2), 'Accepted orders not delivered yet. Added once delivered.', 'fa-hourglass-half', 'bg-brand-50 text-brand-600'],
            ['Scheduled', 'A$'.number_format($balance->scheduled, 2), 'Payouts the team has scheduled but not sent yet.', 'fa-calendar-check', 'bg-saffron/20 text-amber-600'],
            ['Paid out', 'A$'.number_format($balance->paidOut, 2), 'Everything transferred to you so far.', 'fa-building-columns', 'bg-sky-50 text-sky-600'],
        ];
    @endphp

    <x-dashboard.header title="Payouts" subtitle="What Taste of Indonesia owes you and every transfer to your bank account." />

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Balance">
        @foreach ($tiles as [$label, $value, $hint, $icon, $tone])
            <div class="card p-5">
                <span class="grid h-10 w-10 place-items-center rounded-xl {{ $tone }}"><i class="fa-solid {{ $icon }}"></i></span>
                <p class="mt-4 text-sm text-ink-muted">{{ $label }}</p>
                <p class="font-display text-2xl font-bold">{{ $value }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ $hint }}</p>
            </div>
        @endforeach
    </section>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <section class="card p-6">
            <h2 class="text-xl font-bold">Payout history</h2>
            @if ($payouts->isEmpty())
                <p class="mt-4 text-sm text-ink-muted">No payouts yet. Once customers' orders are delivered, the team transfers what you've earned to your bank account.</p>
            @else
                <ul class="mt-4 divide-y divide-ink/5">
                    @foreach ($payouts as $payout)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $payout->payout_date?->format('j M Y') ?? $payout->created_at->format('j M Y') }}</p>
                                <p class="truncate text-sm text-ink-muted">
                                    {{ collect([$payout->reference ? 'Ref '.$payout->reference : null, $payout->description])->filter()->join(' · ') ?: 'Bank transfer' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span @class(['badge', 'bg-emerald-50 text-emerald-700' => $payout->status === PayoutStatus::Paid, 'bg-amber-50 text-amber-700' => $payout->status === PayoutStatus::Pending])>{{ $payout->status->label() }}</span>
                                <span class="font-display text-lg font-bold">A${{ number_format((float) $payout->amount, 2) }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6">{{ $payouts->links() }}</div>
            @endif
        </section>

        <aside class="space-y-6">
            <form method="POST" action="{{ route('dashboard.payouts.details') }}" class="card space-y-4 p-6">
                @csrf
                @method('PUT')
                <div>
                    <h2 class="text-xl font-bold">Bank account</h2>
                    @if ($business->hasPayoutDetails())
                        <p class="mt-1 text-sm text-ink-muted">Payouts go to <span class="font-semibold text-ink">{{ $business->maskedPayoutAccount() }}</span>. Enter the details again to change it.</p>
                    @else
                        <p class="mt-1 text-sm text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Add an Australian bank account so we can pay you.</p>
                    @endif
                </div>
                <x-form.input name="payout_account_name" label="Account name" :value="$business->hasPayoutDetails() ? $business->payout_account_name : ''" required maxlength="100" autocomplete="off" />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-[8rem_minmax(0,1fr)] lg:grid-cols-1 xl:grid-cols-[8rem_minmax(0,1fr)]">
                    <x-form.input name="payout_bsb" label="BSB" required inputmode="numeric" maxlength="7" placeholder="062-000" autocomplete="off" />
                    <x-form.input name="payout_account_number" label="Account number" required inputmode="numeric" maxlength="11" autocomplete="off" />
                </div>
                <p class="text-xs text-ink-muted"><i class="fa-solid fa-lock mr-1"></i>Stored encrypted and only shown to the Taste of Indonesia team.</p>
                <button type="submit" class="btn-primary w-full">Save bank account</button>
            </form>

            <section class="card p-6 text-sm text-ink-soft">
                <h2 class="text-base font-bold text-ink">How payouts work</h2>
                <ul class="mt-3 list-disc space-y-1.5 pl-5">
                    <li>You earn the order total minus the Taste of Indonesia service fee.</li>
                    <li>An order counts once it's delivered or collected.</li>
                    <li>Refunds to customers come out of that order's earnings.</li>
                    <li>The team transfers your balance to your bank account and emails you each time.</li>
                </ul>
            </section>
        </aside>
    </div>
</x-layouts.dashboard>
