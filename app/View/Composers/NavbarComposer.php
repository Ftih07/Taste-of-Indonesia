<?php

namespace App\View\Composers;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoleName;
use App\Models\Message;
use App\Models\Order;
use Illuminate\View\View;

/**
 * Counts and role flags for the site navbar, computed once per request
 * instead of inline queries in the view.
 */
class NavbarComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        if (! $user) {
            $view->with('nav', null);

            return;
        }

        $roles = $user->roles()->pluck('name');

        $view->with('nav', [
            'notifications' => $user->notifications()->where('is_read', false)->count(),
            'messages' => Message::unreadBy($user->id)
                ->whereHas('chat', fn ($q) => $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id))
                ->count(),
            // Paid orders still on their way (unpaid checkouts are not orders yet for the customer).
            'activeOrders' => Order::where('user_id', $user->id)
                ->whereIn('delivery_status', [DeliveryStatus::Waiting->value, DeliveryStatus::Confirmed->value, DeliveryStatus::Assigned->value, DeliveryStatus::OnDelivery->value])
                ->whereHas('payment', fn ($q) => $q->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Paid->value]))
                ->count(),
            'isSeller' => $roles->contains(RoleName::Seller->value),
            'isPartner' => $roles->contains(RoleName::Partner->value),
            'chatRoute' => $roles->contains(RoleName::Seller->value) ? 'chat.seller' : ($roles->contains(RoleName::Partner->value) ? 'chat.partner' : 'chat.customer'),
            // Customers without a business (or a pending claim) can start selling.
            'canStartSelling' => $roles->contains(RoleName::Customer->value)
                && $user->business === null
                && $user->businessClaim?->status !== 'pending',
        ]);
    }
}
