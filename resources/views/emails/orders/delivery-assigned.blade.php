<x-mail::message>
# New delivery for you

Order **#{{ $order->order_number }}**, {{ $order->items->sum('quantity') }} item(s).

**Pick up from:** {{ collect([$store->name ?? 'Store', $store->address ?? null])->filter()->implode(', ') }}

**Deliver to:** {{ collect([$order->user->name ?? 'Customer', $order->shipping_address])->filter()->implode(', ') }}

@if ($order->delivery_note)
**Note from the customer:** {{ $order->delivery_note }}
@endif

<x-mail::button :url="$url">
Open the delivery
</x-mail::button>

Terima kasih,<br>
the Taste of Indonesia team
</x-mail::message>
