{{-- Error page that needs no database (500, 503): no navbar counts, no session data. --}}
@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · Taste of Indonesia</title>
    <link rel="icon" href="{{ asset('assets/images/logo/logo.png') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center px-4">
    <main class="max-w-md text-center">
        <a href="{{ url('/') }}" class="font-display text-xl font-bold"><span class="text-brand-500">Taste</span> of Indonesia</a>
        <p class="mt-10 font-display text-7xl font-bold text-brand-500">{{ $code }}</p>
        <h1 class="mt-4 text-3xl font-bold">{{ $title }}</h1>
        <p class="mt-3 text-ink-muted">{{ $message }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
    </main>
</body>
</html>
