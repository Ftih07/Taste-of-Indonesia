@php
    $pickup = $order->delivery_option === 'pickup';
    $place = $order->pickupBusiness ?? $order->business;
    $delivery = (float) $order->delivery_fee + (float) $order->shipping_cost;
    $cardFee = (float) $order->gross_price - (float) $order->total_price;
@endphp
<x-mail::message>
# Thanks for your order!

{{ $order->business->name ?? 'The store' }} has received order **#{{ $order->order_number }}**.

@include('emails.orders.partials.items')

<x-mail::table>
| | |
|:--|--:|
| Items | A${{ number_format($order->subtotal, 2) }} |
@if ((float) $order->discount > 0)
| Voucher {{ $order->voucher_code }} | −A${{ number_format($order->discount, 2) }} |
@endif
@if ($delivery > 0)
| Delivery | A${{ number_format($delivery, 2) }} |
@endif
@if ((float) $order->tax > 0)
| Tax | A${{ number_format($order->tax, 2) }} |
@endif
| Service fee | A${{ number_format($order->order_fee, 2) }} |
@if ($cardFee > 0.004)
| Card processing | A${{ number_format($cardFee, 2) }} |
@endif
| **Total** | **A${{ number_format($order->gross_price, 2) }}** |
</x-mail::table>

@if ($pickup)
**Pickup from:** {{ $place->name ?? '' }}, {{ $place->address ?? '' }}
@else
**Delivering to:** {{ $order->shipping_address }}
@endif

Nothing is charged until the store accepts your order; we'll email you when it does.
@if ($deadline)
If the store hasn't accepted by **{{ $deadline }}**, the order is cancelled and your card is released.
@endif

<x-mail::button :url="$url">
Track your order
</x-mail::button>

Your invoice is attached.

Terima kasih,<br>
the Taste of Indonesia team
</x-mail::message>
