<?php

namespace Tests\Feature;

use App\Livewire\ChatSidebar;
use App\Models\Chat;
use App\Models\Message;
use Livewire\Livewire;
use Tests\TestCase;

class ChatUnreadTest extends TestCase
{
    public function test_unread_counts_and_marking_as_read_agree_everywhere(): void
    {
        $customer = $this->customer();
        [$seller, $business] = $this->seller();
        $chat = Chat::create(['user_one_id' => $customer->id, 'user_two_id' => $seller->id, 'business_id' => $business->id]);

        foreach (['Halo', 'Pesanan siap'] as $text) {
            Message::create(['chat_id' => $chat->id, 'sender_id' => $seller->id, 'message' => $text, 'type' => 'text']);
        }
        Message::create(['chat_id' => $chat->id, 'sender_id' => $customer->id, 'message' => 'Ok', 'type' => 'text']);

        $this->actingAs($customer);

        $chats = Livewire::test(ChatSidebar::class)->instance()->chats;
        $this->assertSame(2, $chats->first()->unread_count);
        $this->assertFalse($chats->first()->relationLoaded('messages'), 'sidebar should not load every message');
        $this->assertSame('Ok', $chats->first()->latestMessage->message);
        $this->assertSame(2, $chat->fresh()->unreadCountFor($customer->id));

        $this->get(route('chat.customer', ['chat_id' => $chat->id]))->assertOk();

        $this->assertSame(0, $chat->fresh()->unreadCountFor($customer->id));
        $this->assertSame(0, Message::where('chat_id', $chat->id)->where('sender_id', $seller->id)->where('is_read', false)->count());
        $this->assertSame(1, $chat->fresh()->unreadCountFor($seller->id));
    }
}
