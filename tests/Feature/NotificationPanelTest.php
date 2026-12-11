<?php

namespace Tests\Feature;

use App\Models\Notification;
use Tests\TestCase;

class NotificationPanelTest extends TestCase
{
    public function test_the_panel_lists_only_your_own_notifications_and_marks_them_read_in_place(): void
    {
        $user = $this->customer();
        $mine = Notification::create(['user_id' => $user->id, 'title' => 'Order confirmed', 'message' => 'Preparing it', 'url' => 'http://old-host:8000/orders', 'is_read' => false]);
        Notification::create(['user_id' => $this->customer()->id, 'title' => 'Not yours', 'message' => '…', 'is_read' => false]);

        $this->actingAs($user)->getJson(route('notifications.latest'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', 'Order confirmed')
            ->assertJsonPath('items.0.url', '/orders');

        $this->postJson(route('notifications.read', $mine))->assertOk()->assertJsonPath('url', '/orders');
        $this->assertTrue($mine->fresh()->is_read);

        Notification::create(['user_id' => $user->id, 'title' => 'Another', 'message' => '…', 'is_read' => false]);
        $this->postJson(route('notifications.read-all'))->assertOk()->assertJsonPath('unread', 0);
        $this->assertSame(0, $user->notifications()->where('is_read', false)->count());
    }

    public function test_layouts_render_the_panel_and_its_triggers(): void
    {
        $this->actingAs($this->customer())->get(route('home'))
            ->assertSee('aria-labelledby="notifications-title"', false)
            ->assertSee('Open notifications');

        [$seller] = $this->seller();
        $this->actingAs($seller)->get(route('dashboard'))
            ->assertSee('aria-labelledby="notifications-title"', false)
            ->assertSee('$store.notifications.show()', false);
    }
}
