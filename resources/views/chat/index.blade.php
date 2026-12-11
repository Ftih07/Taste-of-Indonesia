@php $area ??= null; @endphp
<x-dynamic-component :component="$area ? 'layouts.dashboard' : 'layouts.public'" title="Messages" :area="$area ?? 'seller'">
    <section @class(['mx-auto max-w-6xl', 'px-4 py-10' => ! $area])
             x-data="{ showList: @js(! $selectedChat) }"
             x-on:chat-opened.window="showList = false"
             x-on:chat-list.window="showList = true">
        <h1 @class(['font-bold', 'text-4xl' => ! $area, 'text-3xl sm:text-4xl' => $area])>Messages</h1>
        <p class="mt-2 text-ink-muted">
            @if ($area === 'seller')
                Talk to your customers, or to the Taste of Indonesia team.
            @elseif ($area === 'partner')
                Talk to customers and stores about your deliveries, or to the Taste of Indonesia team.
            @else
                Talk to stores about your orders, or to the Taste of Indonesia team.
            @endif
        </p>

        <div class="card mt-8 grid h-[calc(100vh-13rem)] min-h-[32rem] grid-cols-1 overflow-hidden md:grid-cols-[20rem_minmax(0,1fr)]">
            <aside class="min-h-0 flex-col border-r border-ink/5" :class="showList ? 'flex' : 'hidden md:flex'">
                <livewire:chat-sidebar :selected-chat-id="$selectedChat?->id" />
            </aside>

            <div class="min-h-0 min-w-0 flex-col" :class="showList ? 'hidden md:flex' : 'flex'">
                @if ($selectedChat)
                    <livewire:chat-box :chat-id="$selectedChat->id" />
                @else
                    <div class="m-auto max-w-sm p-8 text-center">
                        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-2xl text-brand-500"><i class="fa-regular fa-comments"></i></span>
                        <h2 class="mt-5 text-xl font-bold">No conversations yet</h2>
                        @if ($area)
                            <p class="mt-2 text-sm text-ink-muted">Conversations about orders appear here.</p>
                        @else
                            <p class="mt-2 text-sm text-ink-muted">When you order from a store, its updates and messages appear here.</p>
                            <a href="{{ route('tokorestoran') }}" class="btn-primary mt-6">Explore stores</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-dynamic-component>
