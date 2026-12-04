@props([
    'title' => null,
    'description' => 'Discover authentic Indonesian restaurants, grocery shops and events across Australia, and order online.',
    'image' => null,
    'canonical' => null,
])

@php
    $pageTitle = $title ? $title.' · Taste of Indonesia' : 'Taste of Indonesia — Indonesian food in Australia';
    $ogImage = $image ?: asset('assets/images/logo/logo.png');
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 160) }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <link rel="icon" href="{{ asset('assets/images/logo/logo.png') }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Taste of Indonesia">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 200) }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">

    {{ $head ?? '' }}

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <script>
        window.TOI = {
            authenticated: @json(auth()->check()),
            loginUrl: @json(route('login')),
        };
    </script>
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:shadow-card">Skip to content</a>

    <x-site.navbar />
    <x-site.flash />

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <x-site.footer />

    @auth
        <x-cart.drawer />
    @endauth

    {{-- Page scripts register Alpine components on 'alpine:init', so they load before Livewire starts Alpine. --}}
    @stack('scripts')
    @livewireScripts
</body>
</html>
