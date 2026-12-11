<?php

namespace App\View\Composers;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Message;
use App\Models\Order;
use Illuminate\View\View;

/**
 * Sidebar data for the seller dashboard and the courier portal: the
 * business, and the counts shown as badges next to the menu items.
 */
class DashboardComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        if (! $user) {
            $view->with('panel', null);

            return;
        }

        $business = $user->business;

        $view->with('panel', [
            'user' => $user,
            'business' => $business,
            'notifications' => $user->notifications()->where('is_read', false)->count(),
            'messages' => Message::unreadBy($user->id)
                ->whereHas('chat', fn ($q) => $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id))
                ->count(),
            // Paid (authorised) orders the seller still has to accept or reject.
            'newOrders' => $business
                ? Order::where('business_id', $business->id)
                    ->where('delivery_status', DeliveryStatus::Waiting->value)
                    ->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Pending->value))
                    ->count()
                : 0,
            // Virtual stores' orders waiting to be collected here ("Pickups here", only for host stores).
            'hostsPickups' => $business !== null && $business->virtualBusinesses()->exists(),
            'readyPickups' => $business
                ? Order::where('pickup_business_id', $business->id)
                    ->where('delivery_option', 'pickup')
                    ->where('delivery_status', DeliveryStatus::Confirmed->value)
                    ->count()
                : 0,
            'activeDeliveries' => Order::where('partner_id', $user->id)
                ->whereIn('delivery_status', [DeliveryStatus::Assigned->value, DeliveryStatus::OnDelivery->value])
                ->count(),
        ]);
    }
}
