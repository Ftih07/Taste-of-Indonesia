<?php

namespace App\Livewire;

use App\Models\Chat;
use App\Models\Message;
use App\Services\ChatService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class ChatBox extends Component
{
    use WithFileUploads;

    /**
     * Locked: public Livewire properties can be changed from the browser, and
     * every action below works on this chat. Switching goes through
     * switchChat(), which checks membership.
     */
    #[Locked]
    public int $chatId;

    public ?string $message = null;

    public $image;

    /** Replies a customer can insert with one tap. */
    public const QUICK_REPLIES = [
        'Can you give me an update on my order?',
        'Is my food ready for pickup/delivery?',
        'Can I change something in my order?',
        'Do you have any specials today?',
        'Thank you for the service!',
    ];

    protected function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:2000', 'required_without:image'],
            'image' => ['nullable', 'image', 'max:2048'],
        ];
    }

    protected function messages(): array
    {
        return ['message.required_without' => 'Type a message or attach a photo.'];
    }

    public function mount(int $chatId): void
    {
        $this->switchChat($chatId);
    }

    #[On('chat:switch')]
    public function switchChat(int $chatId): void
    {
        $chat = Chat::findOrFail($chatId);
        abort_unless($chat->hasParticipant((int) auth()->id()), 403);

        $this->chatId = $chat->id;
        $this->reset(['message', 'image']);
        $this->resetValidation();
        $this->dispatch('chat:scroll-bottom');
    }

    public function insertQuickMessage(int $index): void
    {
        $this->message = self::QUICK_REPLIES[$index] ?? $this->message;
    }

    public function send(): void
    {
        $chat = $this->chat();
        $this->message = filled($this->message) ? trim($this->message) : null;
        $this->validate();

        $imagePath = $this->image?->store('chat_images', 'public');

        // Users only send text or images; "system" messages come from NotifyOrderStatusChange.
        ChatService::sendMessage($chat->id, auth()->id(), $this->message, $imagePath ? 'image' : 'text', $imagePath);

        $this->reset(['message', 'image']);
        $this->dispatch('chat:scroll-bottom');
        $this->dispatch('chat:sent');
    }

    public function render()
    {
        $chat = $this->chat()->load(['userOne:id,name', 'userTwo:id,name', 'business:id,name,user_id,logo,slug']);
        $userId = (int) auth()->id();

        ChatService::markAsRead($chat->id, $userId);

        return view('livewire.chat-box', [
            'chat' => $chat,
            'label' => $chat->labelFor($userId),
            'messages' => $this->loadMessages($chat),
            'isCustomer' => $chat->business && (int) $chat->business->user_id !== $userId,
        ]);
    }

    /**
     * @return Collection<int, Message>
     */
    private function loadMessages(Chat $chat): Collection
    {
        return $chat->messages()->with('sender:id,name')->oldest()->get();
    }

    private function chat(): Chat
    {
        $chat = Chat::findOrFail($this->chatId);
        abort_unless($chat->hasParticipant((int) auth()->id()), 403);

        return $chat;
    }
}
