@props(['key', 'placeholder'])
{{-- An operator detail from config/legal.php, or a highlighted placeholder while it's missing. --}}
@if (filled(config("legal.$key")))@if ($key === 'email')<a href="mailto:{{ config('legal.email') }}">{{ config('legal.email') }}</a>@else{{ config("legal.$key") }}@endif@else<mark class="rounded bg-saffron/30 px-1 text-ink">[{{ $placeholder }}]</mark>@endif