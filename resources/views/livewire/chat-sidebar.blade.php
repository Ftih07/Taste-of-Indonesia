<div class="flex h-full min-h-0 flex-col" wire:poll.10s.visible>
    <h2 class="border-b border-ink/5 px-5 py-4 font-sans font-bold">Conversations</h2>

    <ul class="flex-1 overflow-y-auto">
        @forelse ($chats as $chat)
            @php
                $label = $chat->labelFor($userId);
                $last = $chat->latestMessage;
                $preview = match (true) {
                    $last === null => 'No messages yet',
                    $last->type === 'image' => '📷 Photo',
                    default => \Illuminate\Support\Str::limit((string) $last->message, 40),
                };
            @endphp
            <li wire:key="chat-{{ $chat->id }}">
                <button type="button" wire:click="selectChat({{ $chat->id }})" x-on:click="$dispatch('chat-opened')"
                        @class(['flex w-full items-start gap-3 px-5 py-4 text-left transition hover:bg-sand', 'bg-brand-50 hover:bg-brand-50' => $selectedChatId === $chat->id])
                        @if ($selectedChatId === $chat->id) aria-current="true" @endif>
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-100 font-display text-lg font-bold text-brand-600">
                        {{ mb_strtoupper(mb_substr($label['title'], 0, 1)) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline justify-between gap-2">
                            <span class="truncate font-semibold">{{ $label['title'] }}</span>
                            @if ($last)
                                <time class="shrink-0 text-xs text-ink-muted">{{ $last->created_at->isToday() ? $last->created_at->format('H:i') : $last->created_at->format('d M') }}</time>
                            @endif
                        </span>
                        @if ($label['subtitle'])
                            <span class="block truncate text-xs text-ink-muted">{{ $label['subtitle'] }}</span>
                        @endif
                        <span class="mt-0.5 flex items-center justify-between gap-2">
                            <span @class(['truncate text-sm', 'font-semibold text-ink' => $chat->unread_count > 0, 'text-ink-muted' => $chat->unread_count === 0])>
                                @if ($last && (int) $last->sender_id === $userId && $last->type !== 'system')You: @endif{{ $preview }}
                            </span>
                            @if ($chat->unread_count > 0)
                                <span class="badge shrink-0 bg-brand-500 text-white">{{ $chat->unread_count > 9 ? '9+' : $chat->unread_count }}<span class="sr-only"> unread</span></span>
                            @endif
                        </span>
                    </span>
                </button>
            </li>
        @empty
            <li class="px-5 py-10 text-center text-sm text-ink-muted">No conversations yet.</li>
        @endforelse
    </ul>
</div>
