@php
    $store = $order->business->name ?? 'The store';
    $place = $order->pickupBusiness ?? $order->business;
@endphp
<x-mail::message>
@if ($status === App\Enums\DeliveryStatus::Confirmed)
# Your order is being prepared

{{ $store }} accepted order **#{{ $order->order_number }}** and your card was charged **A${{ number_format($order->gross_price, 2) }}**.

@if ($pickup)
Collect it from **{{ $place->name ?? $store }}**, {{ $place->address ?? '' }}.
@else
We'll email you again when it's on its way.
@endif
@elseif ($status === App\Enums\DeliveryStatus::OnDelivery)
# Your order is on its way

Order **#{{ $order->order_number }}** from {{ $store }} has left the store and is heading to {{ $order->shipping_address }}.
@elseif ($status === App\Enums\DeliveryStatus::Delivered)
# Selamat makan!

Order **#{{ $order->order_number }}** from {{ $store }} was {{ $pickup ? 'collected' : 'delivered' }}. How was it? A short review helps {{ $store }} and other customers.
@else
# Your order was cancelled

Order **#{{ $order->order_number }}** from {{ $store }} was cancelled.

@if ($order->payment?->status === App\Enums\PaymentStatus::Paid)
Your card was charged for this order, so the Taste of Indonesia team will arrange a refund. Reply to this email if you have questions.
@else
Your card was **not charged**: the hold on it has been released (your bank may take a few days to show it).
@endif
@endif

<x-mail::button :url="$status === App\Enums\DeliveryStatus::Delivered ? route('orders.index') : $url">
{{ $status === App\Enums\DeliveryStatus::Delivered ? 'Leave a review' : 'View your order' }}
</x-mail::button>

Terima kasih,<br>
the Taste of Indonesia team
</x-mail::message>
