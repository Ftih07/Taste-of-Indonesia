<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Support\OrderStatusFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * "Pickups here": orders of virtual stores (e.g. an Indonesian partner's
 * goods) that customers collect at this seller's physical store. The host
 * only sees what it needs to hand the order over: no prices or payouts.
 */
class PickupHandoverController extends Controller
{
    public function index(Request $request)
    {
        $business = Auth::user()->business;
        $tab = $request->validate(['tab' => ['nullable', Rule::in(['ready', 'collected'])]])['tab'] ?? 'ready';

        // Only accepted orders: before that the virtual store may still reject them.
        $base = Order::where('pickup_business_id', $business->id)
            ->where('delivery_option', 'pickup')
            ->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Paid->value));

        $ready = (clone $base)->where('delivery_status', DeliveryStatus::Confirmed->value);
        $collected = (clone $base)->where('delivery_status', DeliveryStatus::Delivered->value);

        $orders = ($tab === 'collected' ? $collected : $ready)
            ->with(['business:id,name', 'user:id,name', 'payment:id,status', 'items'])
            ->orderBy($tab === 'collected' ? 'updated_at' : 'created_at', $tab === 'collected' ? 'desc' : 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.pickups.index', [
            'business' => $business,
            'orders' => $orders,
            'tab' => $tab,
            'readyCount' => (clone $ready)->count(),
            'virtualStores' => $business->virtualBusinesses()->orderBy('name')->pluck('name'),
        ]);
    }

    public function collected(Order $order)
    {
        $this->authorize('handOver', $order);

        if (OrderStatusFlow::forPickupHost($order) === []) {
            return back()->withErrors(['order' => 'This order can no longer be marked as collected.']);
        }

        // NotifyOrderStatusChange tells the customer and the virtual store.
        $order->update(['delivery_status' => DeliveryStatus::Delivered->value]);

        return back()->with('success', "Order #{$order->order_number} marked as collected.");
    }
}
