@extends('layouts.app')

@section('content')
@include('dashboard.partials.navbar')

<div class="container mx-auto px-4 py-12">
    <div class="max-w-2xl mx-auto bg-white rounded-2xl shadow-lg border border-gray-100 p-8 text-center">
        <div class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-gray-900">Online orders are paused for {{ $business->name }}</h1>
        <p class="mt-3 text-gray-600">
            An administrator has paused online ordering for this business, so it doesn't appear as orderable
            and you can't receive new orders. Your listing, menu and reviews stay visible.
        </p>
        <p class="mt-2 text-gray-600">Send us a message if you think this is a mistake or want to resume selling.</p>

        <a href="{{ route('chat.seller') }}"
           class="mt-8 inline-flex items-center gap-2 rounded-xl bg-orange-500 px-6 py-3 font-semibold text-white hover:bg-orange-600">
            Message the Taste of Indonesia team
        </a>
    </div>
</div>
@endsection
