<div class="flex h-full min-h-0 flex-col" wire:poll.4s.visible
     x-data="{
         stick: true,
         toBottom() { this.$refs.scroller.scrollTop = this.$refs.scroller.scrollHeight },
     }"
     x-init="
         toBottom();
         $wire.on('chat:scroll-bottom', () => $nextTick(() => toBottom()));
         new MutationObserver(() => stick && toBottom()).observe($refs.scroller, { childList: true, subtree: true });
     ">
    <header class="flex items-center gap-3 border-b border-ink/5 px-4 py-3 sm:px-5">
        <button type="button" class="btn-ghost -ml-2 !px-3 md:hidden" x-on:click="$dispatch('chat-list')" aria-label="Back to conversations">
            <i class="fa-solid fa-arrow-left"></i>
        </button>
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-100 font-display font-bold text-brand-600">
            {{ mb_strtoupper(mb_substr($label['title'], 0, 1)) }}
        </span>
        <div class="min-w-0">
            <p class="truncate font-semibold">{{ $label['title'] }}</p>
            @if ($label['subtitle'])
                <p class="truncate text-xs text-ink-muted">{{ $label['subtitle'] }}</p>
            @endif
        </div>
        @if ($isCustomer && $chat->business?->slug)
            <a href="{{ route('business.show', $chat->business->slug) }}" class="btn-secondary ml-auto shrink-0 !px-4 !py-1.5 text-xs">
                <i class="fa-solid fa-store"></i><span class="hidden sm:inline">View store</span>
            </a>
        @endif
    </header>

    <div x-ref="scroller" x-on:scroll="stick = $el.scrollHeight - $el.scrollTop - $el.clientHeight < 80"
         class="flex-1 space-y-3 overflow-y-auto bg-sand/60 px-4 py-6 sm:px-6" aria-live="polite">
        @php $lastDate = null; @endphp
        @forelse ($messages as $msg)
            @php
                $date = $msg->created_at->isToday() ? 'Today' : ($msg->created_at->isYesterday() ? 'Yesterday' : $msg->created_at->format('d M Y'));
                $mine = (int) $msg->sender_id === (int) auth()->id();
            @endphp
            @if ($date !== $lastDate)
                <p class="py-2 text-center" wire:key="date-{{ $msg->id }}"><span class="badge bg-white text-ink-muted shadow-sm">{{ $date }}</span></p>
                @php $lastDate = $date; @endphp
            @endif

            @if ($msg->type === 'system')
                <div class="mx-auto max-w-md rounded-xl bg-saffron/15 px-4 py-2 text-center text-sm text-ink-soft" wire:key="msg-{{ $msg->id }}">
                    <i class="fa-solid fa-circle-info mr-1 text-saffron"></i><span class="whitespace-pre-line">{{ $msg->message }}</span>
                    <time class="mt-1 block text-xs text-ink-muted">{{ $msg->created_at->format('H:i') }}</time>
                </div>
            @else
                <div @class(['flex', 'justify-end' => $mine]) wire:key="msg-{{ $msg->id }}">
                    <div @class([
                        'max-w-[80%] rounded-2xl px-4 py-2.5 shadow-sm sm:max-w-[70%]',
                        'rounded-br-md bg-brand-500 text-white' => $mine,
                        'rounded-bl-md bg-white text-ink' => ! $mine,
                    ])>
                        @if ($msg->image_path)
                            <a href="{{ asset('storage/'.$msg->image_path) }}" target="_blank" rel="noopener" class="block">
                                <img src="{{ asset('storage/'.$msg->image_path) }}" alt="Photo from {{ $mine ? 'you' : ($msg->sender->name ?? 'the other person') }}"
                                     class="max-h-60 rounded-xl" loading="lazy" x-on:error="$el.replaceWith('Photo unavailable')">
                            </a>
                        @endif
                        @if ($msg->message)
                            <p @class(['whitespace-pre-line break-words', 'mt-2' => $msg->image_path])>{{ $msg->message }}</p>
                        @endif
                        <p @class(['mt-1 flex items-center justify-end gap-1 text-[0.7rem]', 'text-white/75' => $mine, 'text-ink-muted' => ! $mine])>
                            <time>{{ $msg->created_at->format('H:i') }}</time>
                            @if ($mine)
                                <i class="fa-solid {{ $msg->is_read ? 'fa-check-double' : 'fa-check' }}" aria-label="{{ $msg->is_read ? 'Read' : 'Sent' }}"></i>
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        @empty
            <p class="py-16 text-center text-sm text-ink-muted">No messages yet. Say hello!</p>
        @endforelse
    </div>

    <form wire:submit="send" class="space-y-3 border-t border-ink/5 bg-white p-3 sm:p-4">
        @if ($isCustomer)
            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" aria-label="Quick replies">
                @foreach (\App\Livewire\ChatBox::QUICK_REPLIES as $index => $reply)
                    <button type="button" wire:click="insertQuickMessage({{ $index }})" class="shrink-0 rounded-full border border-ink/10 px-3 py-1 text-xs text-ink-soft transition hover:border-brand-300 hover:bg-brand-50">
                        {{ $reply }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($image)
            <div class="relative inline-block">
                <img src="{{ $image->temporaryUrl() }}" alt="Photo to send" class="h-20 rounded-xl object-cover">
                <button type="button" wire:click="$set('image', null)" class="absolute -right-2 -top-2 grid h-6 w-6 place-items-center rounded-full bg-ink text-xs text-white" aria-label="Remove photo">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        @if ($errors->any())
            <p class="text-sm text-red-600" role="alert">{{ $errors->first('message') ?: $errors->first('image') }}</p>
        @endif

        <div class="flex items-end gap-2">
            <label class="btn-ghost shrink-0 cursor-pointer !px-3" title="Attach a photo">
                <i class="fa-regular fa-image text-lg"></i><span class="sr-only">Attach a photo</span>
                <input type="file" wire:model="image" accept="image/*" class="sr-only">
            </label>
            <label class="flex-1">
                <span class="sr-only">Message</span>
                <textarea wire:model="message" rows="1" placeholder="Type a message…" maxlength="2000"
                          class="input max-h-32 resize-none rounded-2xl"
                          x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send() }"></textarea>
            </label>
            <button type="submit" class="btn-primary shrink-0 !px-4" wire:loading.attr="disabled" wire:target="send,image" aria-label="Send">
                <i class="fa-solid fa-paper-plane" wire:loading.remove wire:target="send"></i>
                <i class="fa-solid fa-spinner fa-spin" wire:loading wire:target="send"></i>
            </button>
        </div>
    </form>
</div>
