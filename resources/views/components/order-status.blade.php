@props(['status', 'pickup' => false])

@php
    $case = App\Enums\DeliveryStatus::tryFrom((string) $status);
    $label = $case === App\Enums\DeliveryStatus::Delivered && $pickup ? 'Picked up' : ($case?->label() ?? ucfirst((string) $status));
    $tone = match ($case) {
        App\Enums\DeliveryStatus::Waiting => 'bg-amber-100 text-amber-800',
        App\Enums\DeliveryStatus::Confirmed, App\Enums\DeliveryStatus::Assigned => 'bg-sky-100 text-sky-800',
        App\Enums\DeliveryStatus::OnDelivery => 'bg-violet-100 text-violet-800',
        App\Enums\DeliveryStatus::Delivered => 'bg-emerald-100 text-emerald-800',
        App\Enums\DeliveryStatus::Canceled => 'bg-red-100 text-red-700',
        default => 'bg-sand text-ink-soft',
    };
@endphp

<span {{ $attributes->class(['badge', $tone]) }}>{{ $label }}</span>
