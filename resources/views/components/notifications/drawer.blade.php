{{-- Slide-over notifications panel, driven by Alpine.store('notifications') (resources/js/notifications.js).
     Included once per layout for signed-in users (outside the navbar: its backdrop-blur would trap a fixed panel).
     Triggers call $store.notifications.show() and seed the unread count with x-init. --}}
<div x-data x-cloak x-show="$store.notifications.open" class="relative z-50"
     role="dialog" aria-modal="true" aria-labelledby="notifications-title" @keydown.escape.window="$store.notifications.open = false">
    <div x-show="$store.notifications.open" x-transition.opacity class="fixed inset-0 bg-ink/40" @click="$store.notifications.open = false"></div>

    <div x-show="$store.notifications.open"
         x-transition:enter="transform transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transform transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
         class="fixed inset-y-0 right-0 flex w-full max-w-md flex-col bg-white text-ink shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-ink/5 px-6 py-4">
            <div>
                <h2 id="notifications-title" class="text-xl font-bold">Notifications</h2>
                <p class="text-xs text-ink-muted" x-text="$store.notifications.unread > 0 ? $store.notifications.unread + ' unread' : 'You\'re all caught up'"></p>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" x-show="$store.notifications.unread > 0" class="btn-ghost !px-3 text-sm" @click="$store.notifications.readAll()">
                    <i class="fa-solid fa-check-double"></i>Mark all read
                </button>
                <button type="button" class="btn-ghost !px-3" @click="$store.notifications.open = false" aria-label="Close notifications"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto">
            <p x-show="$store.notifications.loading && ! $store.notifications.loaded" class="px-6 py-10 text-center text-sm text-ink-muted">
                <i class="fa-solid fa-spinner fa-spin mr-1"></i>Loading…
            </p>
            <p x-show="$store.notifications.error" x-text="$store.notifications.error" class="mx-6 mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700"></p>

            <template x-if="$store.notifications.loaded && $store.notifications.items.length === 0">
                <div class="flex h-full flex-col items-center justify-center px-6 text-center">
                    <span class="grid h-14 w-14 place-items-center rounded-full bg-brand-50 text-xl text-brand-500"><i class="fa-regular fa-bell"></i></span>
                    <p class="mt-4 font-semibold">No notifications yet</p>
                    <p class="mt-1 text-sm text-ink-muted">Order updates and news about your account show up here.</p>
                </div>
            </template>

            <ul class="divide-y divide-ink/5">
                <template x-for="item in $store.notifications.items" :key="item.id">
                    <li>
                        <button type="button" class="flex w-full gap-3 px-6 py-4 text-left transition hover:bg-sand/60" :class="! item.read && 'bg-brand-50/50'"
                                @click="$store.notifications.openItem(item)">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-sm" :class="item.read ? 'bg-sand text-ink-muted' : 'bg-brand-500 text-white'">
                                <i class="fa-regular fa-bell"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2">
                                    <span class="font-semibold" :class="item.read && 'text-ink-soft'" x-text="item.title"></span>
                                    <span x-show="! item.read" class="h-2 w-2 shrink-0 rounded-full bg-brand-500"><span class="sr-only">Unread</span></span>
                                </span>
                                <span class="mt-0.5 block whitespace-pre-line text-sm text-ink-soft" x-text="item.message"></span>
                                <span class="mt-1 block text-xs text-ink-muted" x-text="item.time"></span>
                            </span>
                        </button>
                    </li>
                </template>
            </ul>
        </div>

        <div class="border-t border-ink/5 px-6 py-3 text-center">
            <a href="{{ route('notifications.index') }}" class="text-sm font-medium text-brand-600 hover:underline">See all notifications</a>
        </div>
    </div>
</div>
