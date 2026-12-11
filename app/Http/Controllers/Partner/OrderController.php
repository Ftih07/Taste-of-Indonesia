<?php

namespace App\Http\Controllers\Partner;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\OrderStatusFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['active', 'delivered', 'all'], true) ? $request->query('tab') : 'active';
        $active = [DeliveryStatus::Assigned->value, DeliveryStatus::OnDelivery->value];

        $base = Order::where('partner_id', Auth::id());

        $orders = (clone $base)
            ->with(['business:id,name,address', 'pickupBusiness:id,name,address', 'user:id,name', 'items:id,order_id,quantity'])
            ->when($tab === 'active', fn ($q) => $q->whereIn('delivery_status', $active))
            ->when($tab === 'delivered', fn ($q) => $q->where('delivery_status', DeliveryStatus::Delivered->value))
            // Active deliveries: the one on the road first, then oldest first.
            ->when($tab === 'active', fn ($q) => $q->orderByRaw('delivery_status = ? desc', [DeliveryStatus::OnDelivery->value])->oldest(), fn ($q) => $q->latest())
            ->paginate(15)
            ->withQueryString();

        return view('partner.orders.index', [
            'orders' => $orders,
            'tab' => $tab,
            'counts' => [
                'active' => (clone $base)->whereIn('delivery_status', $active)->count(),
                'delivered' => (clone $base)->where('delivery_status', DeliveryStatus::Delivered->value)->count(),
                'all' => (clone $base)->count(),
            ],
        ]);
    }

    public function show($id)
    {
        $order = Order::with([
            'business:id,name,address,contact,latitude,longitude',
            'pickupBusiness:id,name,address,contact,latitude,longitude',
            'user:id,name,contact',
            'payment:id,status',
            'items.product' => fn ($q) => $q->withTrashed()->select('id', 'name'),
        ])->where('partner_id', Auth::id())
            ->findOrFail($id);

        return view('partner.orders.show', [
            'order' => $order,
            'nextStatuses' => OrderStatusFlow::forPartner($order),
            'timeline' => OrderStatusFlow::timeline($order),
        ]);
    }

    /**
     * The assigned courier moves the order along: assigned → on_delivery → delivered.
     */
    public function updateStatus(Request $request, Order $order)
    {
        abort_unless($order->partner_id === Auth::id(), 403);

        $request->validate([
            // Rule::in (not Rule::enum()->only): an empty list must reject everything.
            'delivery_status' => ['required', Rule::in(OrderStatusFlow::values(OrderStatusFlow::forPartner($order)))],
        ]);

        // NotifyOrderStatusChange tells the customer.
        $order->update(['delivery_status' => $request->string('delivery_status')->value()]);

        return back()->with('success', 'Delivery status updated.');
    }
}
