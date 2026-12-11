{{-- Errors from accepting, rejecting or updating an order (ApproveOrder / RejectOrder / status validation). --}}
@php
    $message = $errors->first('order') ?: $errors->first('stripe') ?: $errors->first('fulfilled_by') ?: $errors->first('delivery_status') ?: $errors->first('stock');
@endphp

@if ($message)
    <div class="mb-6 flex items-start gap-3 rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
        <p>{{ $message }}</p>
    </div>
@endif
