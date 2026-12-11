@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
    $isPassword = $type === 'password';
@endphp

<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-ink">{{ $label }}</label>
    @if ($isPassword)
        {{-- Password with a show/hide toggle (Alpine). --}}
        <div class="relative mt-1.5" x-data="{ show: false }">
            <input id="{{ $id }}" name="{{ $name }}" type="password" :type="show ? 'text' : 'password'"
                   @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                   {{ $attributes->except('id')->class(['input pr-12', 'border-red-400 focus:border-red-500 focus:ring-red-500' => $error]) }}>
            <button type="button" class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-xl text-ink-muted hover:text-ink"
                    @click="show = ! show" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()" aria-controls="{{ $id }}">
                <i class="fa-regular" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
            </button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
               @if ($type !== 'file') value="{{ old($name, $value) }}" @endif
               @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
               {{ $attributes->except('id')->class(['input mt-1.5', 'border-red-400 focus:border-red-500 focus:ring-red-500' => $error]) }}>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-red-600">{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
