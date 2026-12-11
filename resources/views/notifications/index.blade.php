<x-layouts.public title="Notifications">
    <section class="mx-auto max-w-3xl px-4 py-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-4xl font-bold">Notifications</h1>
                <p class="mt-2 text-ink-muted">
                    {{ $unread > 0 ? $unread.' unread' : "You're all caught up" }} · {{ $notifications->total() }} in total
                </p>
            </div>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn-secondary"><i class="fa-solid fa-check-double"></i>Mark all as read</button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="card mt-8 p-12 text-center">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-50 text-2xl text-brand-500"><i class="fa-regular fa-bell"></i></span>
                <h2 class="mt-5 text-xl font-bold">No notifications yet</h2>
                <p class="mt-2 text-ink-muted">Order updates and messages about your business will show up here.</p>
            </div>
        @else
            <ul class="card mt-8 divide-y divide-ink/5 overflow-hidden">
                @foreach ($notifications as $notification)
                    <li @class(['group relative flex gap-4 p-5 transition hover:bg-sand/60', 'bg-brand-50/50' => ! $notification->is_read])>
                        <span @class([
                            'grid h-10 w-10 shrink-0 place-items-center rounded-full',
                            'bg-brand-500 text-white' => ! $notification->is_read,
                            'bg-sand text-ink-muted' => $notification->is_read,
                        ])><i class="fa-regular fa-bell"></i></span>

                        <form method="POST" action="{{ route('notifications.read', $notification) }}" class="min-w-0 flex-1">
                            @csrf
                            {{-- The whole text opens the notification's link and marks it read. --}}
                            <button type="submit" class="block w-full text-left after:absolute after:inset-0">
                                <span class="flex items-center gap-2">
                                    <span @class(['font-semibold', 'text-ink-soft' => $notification->is_read])>{{ $notification->title }}</span>
                                    @unless ($notification->is_read)
                                        <span class="h-2 w-2 rounded-full bg-brand-500"><span class="sr-only">Unread</span></span>
                                    @endunless
                                </span>
                                <span class="mt-1 block whitespace-pre-line text-sm text-ink-soft">{{ $notification->message }}</span>
                                <time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('d M Y, H:i') }}" class="mt-2 block text-xs text-ink-muted">
                                    {{ $notification->created_at->diffForHumans() }}
                                </time>
                            </button>
                        </form>

                        <form method="POST" action="{{ route('notifications.destroy', $notification) }}" class="relative z-10 self-start"
                              x-data @submit="if (! confirm('Delete this notification?')) $event.preventDefault()">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="grid h-9 w-9 place-items-center rounded-full text-ink-muted opacity-60 transition hover:bg-ink/5 hover:text-red-600 group-hover:opacity-100" aria-label="Delete notification">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $notifications->links() }}</div>
        @endif
    </section>
</x-layouts.public>
