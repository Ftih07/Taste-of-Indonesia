@props(['status', 'pickup' => false])
@use('App\Enums\DeliveryStatus')

@php
    $case = $status instanceof DeliveryStatus ? $status : DeliveryStatus::tryFrom((string) $status);
    $label = $case === DeliveryStatus::Delivered && $pickup ? 'Picked up' : ($case?->label() ?? '—');
    $tone = match ($case) {
        DeliveryStatus::Waiting => 'bg-amber-100 text-amber-800',
        DeliveryStatus::Confirmed, DeliveryStatus::Assigned => 'bg-sky-100 text-sky-800',
        DeliveryStatus::OnDelivery => 'bg-violet-100 text-violet-800',
        DeliveryStatus::Delivered => 'bg-emerald-100 text-emerald-800',
        DeliveryStatus::Canceled => 'bg-red-100 text-red-700',
        default => 'bg-sand text-ink-soft',
    };
@endphp

<span {{ $attributes->class(['badge', $tone]) }}>{{ $label }}</span>
