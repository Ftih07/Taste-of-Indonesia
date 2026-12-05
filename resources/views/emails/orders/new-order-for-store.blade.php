<x-mail::message>
# New order to accept

**{{ $order->user->name ?? 'A customer' }}** ordered from {{ $order->business->name ?? 'your store' }} for **{{ $order->delivery_option === 'pickup' ? 'pickup' : 'delivery' }}**.

@include('emails.orders.partials.items', ['notes' => true])

Your payout: **A${{ number_format($order->total_price - $order->order_fee, 2) }}**

The customer's card is authorised but not charged yet: accepting the order charges it.
@if ($deadline)
Please accept or reject it by **{{ $deadline }}**. After that it is cancelled automatically and the customer's card is released.
@endif

<x-mail::button :url="$url">
Review the order
</x-mail::button>

Terima kasih,<br>
the Taste of Indonesia team
</x-mail::message>
