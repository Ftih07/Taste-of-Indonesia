<x-mail::message>
# Your refund is on its way

We've refunded **A${{ number_format((float) $refund->amount, 2) }}** for order **#{{ $order->order_number }}** from {{ $order->business->name ?? 'the store' }}@if ($refund->reason) ({{ $refund->reason }})@endif.

@if ($full)
That's the full amount you paid.
@else
In total, A${{ number_format($order->refundedCents() / 100, 2) }} of the A${{ number_format((float) $order->gross_price, 2) }} you paid has been refunded.
@endif

It goes back to the card you paid with; your bank usually shows it within 5–10 business days.

<x-mail::button :url="$url">
View your order
</x-mail::button>

Terima kasih,<br>
the Taste of Indonesia team
</x-mail::message>
