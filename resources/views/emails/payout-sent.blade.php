<x-mail::message>
# Your payout is on its way

We've transferred **A${{ number_format((float) $payout->amount, 2) }}** for {{ $business->name ?? 'your store' }} to {{ $business?->maskedPayoutAccount() ?? 'your bank account' }}.

@if ($payout->reference)
Bank reference: **{{ $payout->reference }}**
@endif
@if ($payout->description)

{{ $payout->description }}
@endif

Transfers usually arrive within 1–2 business days. Your balance and every payout are on the Payouts page of your dashboard.

<x-mail::button :url="$url">
View payouts
</x-mail::button>

Terima kasih,<br>
the Taste of Indonesia team
</x-mail::message>
