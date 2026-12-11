@props(['title', 'description'])
@php
    $missing = collect(['entity', 'abn', 'email', 'address'])->reject(fn ($key) => filled(config("legal.$key")));
    $links = ['legal.terms' => 'Terms of use', 'legal.privacy' => 'Privacy policy', 'legal.refunds' => 'Refund policy'];
@endphp
<x-layouts.public :title="$title" :description="$description">
    <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <nav class="flex flex-wrap gap-2 text-sm" aria-label="Legal pages">
            @foreach ($links as $route => $label)
                <a href="{{ route($route) }}" @class(['rounded-full px-4 py-1.5 font-medium transition', 'bg-ink text-white' => request()->routeIs($route), 'bg-sand text-ink-soft hover:bg-ink/10' => ! request()->routeIs($route)])
                   @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <h1 class="mt-8 text-4xl font-bold sm:text-5xl">{{ $title }}</h1>
        <p class="mt-3 text-sm text-ink-muted">Last updated {{ \Illuminate\Support\Carbon::parse(config('legal.updated'))->format('j F Y') }}</p>

        @if ($missing->isNotEmpty())
            <div class="mt-6 rounded-2xl bg-saffron/20 px-5 py-4 text-sm text-ink ring-1 ring-saffron/40" role="note">
                <p class="font-semibold">Draft</p>
                <p class="mt-1">The operator's details (highlighted below) haven't been filled in yet. Set them in <code>.env</code> (<code>LEGAL_*</code>) and have this page reviewed by a lawyer before taking real orders.</p>
            </div>
        @endif

        <div class="rich-text mt-8">
            {{ $slot }}
        </div>
    </section>
</x-layouts.public>
