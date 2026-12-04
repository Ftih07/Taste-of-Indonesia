<?php

namespace Tests\Feature;

use App\Livewire\ChatBox;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ChatAndNotificationsTest extends TestCase
{
    private function storeChat(): array
    {
        $customer = $this->customer();
        [$seller, $business] = $this->seller();
        $chat = Chat::create(['user_one_id' => $customer->id, 'user_two_id' => $seller->id, 'business_id' => $business->id]);

        return [$customer, $seller, $business, $chat];
    }

    public function test_outsiders_cannot_open_a_conversation(): void
    {
        [, , , $chat] = $this->storeChat();

        $this->actingAs($this->customer());
        Livewire::test(ChatBox::class, ['chatId' => $chat->id])->assertForbidden();
    }

    public function test_the_chat_id_cannot_be_swapped_from_the_browser(): void
    {
        [$customer] = $this->storeChat();
        [, , , $otherChat] = $this->storeChat();
        $mine = Chat::where('user_one_id', $customer->id)->sole();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        $this->actingAs($customer);
        Livewire::test(ChatBox::class, ['chatId' => $mine->id])->set('chatId', $otherChat->id);
    }

    public function test_empty_messages_are_rejected_and_users_cannot_send_system_messages(): void
    {
        [$customer, , , $chat] = $this->storeChat();
        $this->actingAs($customer);

        Livewire::test(ChatBox::class, ['chatId' => $chat->id])
            ->set('message', '   ')
            ->call('send')
            ->assertHasErrors('message');
        $this->assertSame(0, Message::count());

        Livewire::test(ChatBox::class, ['chatId' => $chat->id])
            ->set('message', 'Is my order ready?')
            ->call('send')
            ->assertHasNoErrors();
        $this->assertSame('text', Message::sole()->type);
    }

    public function test_customers_see_the_store_name_and_sellers_see_the_customer(): void
    {
        [$customer, $seller, $business, $chat] = $this->storeChat();

        $this->assertSame($business->name, $chat->labelFor($customer->id)['title']);
        $this->assertSame($customer->name, $chat->labelFor($seller->id)['title']);

        $this->actingAs($customer)->get(route('chat.customer', ['chat_id' => $chat->id]))
            ->assertOk()
            ->assertSee($business->name)
            ->assertSee('Quick replies', false);
    }

    public function test_the_chat_page_ignores_conversations_of_other_users(): void
    {
        [, , , $chat] = $this->storeChat();

        $this->actingAs($this->customer())->get(route('chat.customer', ['chat_id' => $chat->id]))
            ->assertOk()
            ->assertSee('No conversations yet');
    }

    public function test_opening_a_notification_marks_it_read_and_stays_on_this_site(): void
    {
        $customer = $this->customer();
        $notification = Notification::create([
            'user_id' => $customer->id, 'title' => 'Order confirmed', 'message' => 'Your order is confirmed',
            'url' => 'http://127.0.0.1:8000/orders?206',
        ]);

        $this->actingAs($customer)->get(route('notifications.index'))->assertOk()->assertSee('Order confirmed')->assertSee('1 unread');

        $this->post(route('notifications.read', $notification))->assertRedirect('/orders?206');
        $this->assertTrue((bool) $notification->fresh()->is_read);
    }

    public function test_mark_all_as_read_and_ownership(): void
    {
        $customer = $this->customer();
        foreach (['A', 'B'] as $title) {
            Notification::create(['user_id' => $customer->id, 'title' => $title, 'message' => 'x']);
        }
        $someoneElses = Notification::create(['user_id' => $this->customer()->id, 'title' => 'C', 'message' => 'x']);

        $this->actingAs($customer)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $customer->notifications()->where('is_read', false)->count());
        $this->assertFalse((bool) $someoneElses->fresh()->is_read);

        $this->post(route('notifications.read', $someoneElses))->assertForbidden();
        $this->delete(route('notifications.destroy', $someoneElses))->assertForbidden();
    }
}
