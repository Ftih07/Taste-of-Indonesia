<x-mail::message>
# A pickup is coming to your store

**{{ $order->user->name ?? 'A customer' }}** will collect order **#{{ $order->order_number }}** from **{{ $order->business->name ?? 'a partner store' }}** at {{ $order->pickupBusiness->name ?? 'your store' }}.

<x-mail::table>
| Item | Qty |
|:-----|:---:|
@foreach ($order->items as $item)
@php $cell = fn (string $text) => str_replace(['|', "\n", "\r"], ['/', ' ', ''], e($text)); @endphp
| {!! $cell($item->display_name) !!}@foreach ($item->options_for_view as $group)<br><small>{!! $cell(($group['group_name'] ?? 'Options').': '.collect($group['items'] ?? [])->pluck('name')->filter()->join(', ')) !!}</small>@endforeach | {{ $item->quantity }} |
@endforeach
</x-mail::table>

Check the order number when the customer arrives, hand the order over, then mark it **Collected** on your Pickups page.

<x-mail::button :url="$url">
Open Pickups here
</x-mail::button>

Terima kasih,<br>
the Taste of Indonesia team
</x-mail::message>
