{{-- One-off messages from redirects (->with('success'|'error')) and the generic 'error' bag key. --}}
@php
    $messages = array_filter([
        'success' => session('success'),
        'error' => session('error') ?? (isset($errors) ? $errors->first('error') : null),
    ]);
@endphp

@if ($messages)
    <div class="mx-auto mt-4 w-full max-w-7xl space-y-2 px-4 sm:px-6 lg:px-8" role="status">
        @foreach ($messages as $type => $message)
            <div x-data="{ show: true }" x-show="show" x-transition
                 @class([
                     'flex items-start gap-3 rounded-2xl px-4 py-3 text-sm shadow-card',
                     'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' => $type === 'success',
                     'bg-red-50 text-red-800 ring-1 ring-red-200' => $type === 'error',
                 ])>
                <i class="fa-solid {{ $type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' }} mt-0.5"></i>
                <p class="flex-1">{{ $message }}</p>
                <button type="button" @click="show = false" class="opacity-60 hover:opacity-100" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endforeach
    </div>
@endif
