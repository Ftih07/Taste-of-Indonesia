<?php

namespace App\Livewire;

use App\Models\Chat;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

class ChatSidebar extends Component
{
    #[Url] // <-- ini bikin state selectedChatId nyantol di query string
    public $selectedChatId;

    protected $listeners = [
        'chat:sent' => '$refresh',
        'chat:selected' => 'selectChat',
    ];

    public function mount($selectedChatId = null)
    {
        $this->selectedChatId = $selectedChatId;
    }

    public function selectChat($chatId)
    {
        $this->selectedChatId = $chatId;

        // kirim event ke ChatBox
        $this->dispatch('chat:switch', chatId: $chatId)->to(ChatBox::class);
    }

    public function getChatsProperty()
    {
        $userId = (int) Auth::id();

        return Chat::with(['userOne:id,name', 'userTwo:id,name', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($query) => $query->unreadBy($userId)])
            ->where(fn ($query) => $query->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
            ->latest('updated_at')
            ->get();
    }

    public function render()
    {
        return view('livewire.chat-sidebar', [
            'chats' => $this->chats,
        ]);
    }
}
