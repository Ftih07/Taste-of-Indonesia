{{-- Order lines as a mail table. $notes: also show the customer's notes (for the store). --}}
<x-mail::table>
| Item | Qty | Total |
|:-----|:---:|------:|
@foreach ($order->items as $item)
@php
    $details = collect($item->options_for_view)->map(fn ($group) => ($group['group_name'] ?? 'Options').': '.collect($group['items'] ?? [])->pluck('name')->filter()->join(', '));
    if (($notes ?? false) && $item->note) {
        $details->push('Note: '.$item->note);
    }
    if (($notes ?? false) && $item->unavailable_preference) {
        $details->push('If unavailable: '.$item->unavailable_preference);
    }
    $cell = fn (string $text) => str_replace(['|', "\n", "\r"], ['/', ' ', ''], e($text));
@endphp
| **{!! $cell($item->display_name) !!}**@foreach ($details as $line)<br><small>{!! $cell($line) !!}</small>@endforeach | {{ $item->quantity }} | A${{ number_format($item->total_price, 2) }} |
@endforeach
</x-mail::table>
