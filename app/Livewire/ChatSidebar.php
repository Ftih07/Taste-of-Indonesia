<?php

namespace App\Livewire;

use App\Models\Chat;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class ChatSidebar extends Component
{
    /** Kept in the query string (?chat_id=…) so a reload reopens the same conversation. */
    #[Url(as: 'chat_id')]
    public ?int $selectedChatId = null;

    public function mount(?int $selectedChatId = null): void
    {
        $this->selectedChatId = $selectedChatId;
    }

    public function selectChat(int $chatId): void
    {
        // ChatBox checks that the user belongs to this chat.
        $this->selectedChatId = $chatId;
        $this->dispatch('chat:switch', chatId: $chatId)->to(ChatBox::class);
    }

    #[On('chat:sent')]
    public function refreshList(): void
    {
        // Re-render only; the list is loaded in render().
    }

    public function render()
    {
        $userId = (int) Auth::id();

        $chats = Chat::with(['userOne:id,name', 'userTwo:id,name', 'business:id,name,user_id', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($query) => $query->unreadBy($userId)])
            ->where(fn ($query) => $query->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
            ->latest('updated_at')
            ->get();

        return view('livewire.chat-sidebar', ['chats' => $chats, 'userId' => $userId]);
    }
}
