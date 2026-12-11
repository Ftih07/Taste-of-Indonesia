<x-mail::message>
# New order to accept

**{{ $order->user->name ?? 'A customer' }}** ordered from {{ $order->business->name ?? 'your store' }} for **{{ $order->delivery_option === 'pickup' ? 'pickup' : 'delivery' }}**.

@include('emails.orders.partials.items', ['notes' => true])

@if ($forAdmin)
This store is managed by the admins: open the order in the admin panel to accept or reject it.
@if ($order->delivery_option === 'delivery' && $order->business?->partner)
Once accepted it goes to **{{ $order->business->partner->name }}** for delivery.
@endif

Store payout: **A${{ number_format($order->sellerPayout(), 2) }}**
@else
Your payout: **A${{ number_format($order->sellerPayout(), 2) }}**
@endif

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
