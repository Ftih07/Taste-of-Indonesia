<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ApproveOrder;
use App\Actions\Orders\OrderStateException;
use App\Actions\Orders\RejectOrder;
use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\OrdersActivation;
use App\Enums\PaymentStatus;
use App\Enums\ShippingType;
use App\Models\Order;
use App\Support\OrderStatusFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderDashboardController extends Controller
{
    public function index(Request $request)
    {
        $business = Auth::user()->business;

        // Verified businesses can sell; the only other state a seller can be in
        // is "paused by an admin" (orders_status = rejected).
        if ($business->orders_status !== OrdersActivation::Approved) {
            return view('dashboard.orders.suspended', compact('business'));
        }

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(DeliveryStatus::class)],
            'q' => 'nullable|string|max:100',
            'delivery_option' => 'nullable|in:pickup,delivery',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        // Unpaid checkouts are not orders yet.
        $base = Order::where('business_id', $business->id)
            ->whereHas('payment', fn ($q) => $q->where('status', '!=', PaymentStatus::Incomplete->value));

        $counts = (clone $base)->selectRaw('delivery_status, COUNT(*) as total')->groupBy('delivery_status')->pluck('total', 'delivery_status');

        $orders = (clone $base)
            ->with(['user:id,name', 'payment:id,status', 'partner:id,name', 'refunds', 'items.product' => fn ($q) => $q->withTrashed()->select('id', 'name')])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('delivery_status', $status))
            ->when($filters['delivery_option'] ?? null, fn ($q, $option) => $q->where('delivery_option', $option))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('order_number', 'like', '%'.$term.'%')
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$term.'%'))
                ->orWhereHas('items.product', fn ($p) => $p->withTrashed()->where('name', 'like', '%'.$term.'%'))))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.orders.index', [
            'business' => $business,
            'orders' => $orders,
            'counts' => $counts,
            'filtered' => array_filter(Arr::except($filters, 'status')) !== [],
        ]);
    }

    public function show($id)
    {
        $business = Auth::user()->business;

        $order = Order::with([
            'user:id,name,email,contact',
            'payment:id,status',
            'partner:id,name',
            'pickupBusiness:id,name,address',
            'refunds',
            'items.product' => fn ($q) => $q->withTrashed(),
        ])->where('business_id', $business->id)
            ->findOrFail($id);

        return view('dashboard.orders.show', [
            'business' => $business,
            'order' => $order,
            'nextStatuses' => OrderStatusFlow::forSeller($order),
            'timeline' => OrderStatusFlow::timeline($order),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorize('manage', $order);

        $validated = $request->validate([
            // Rule::in (not Rule::enum()->only): an empty list must reject everything.
            'delivery_status' => ['required', Rule::in(OrderStatusFlow::values(OrderStatusFlow::forSeller($order)))],
        ]);

        $order->update([
            'delivery_status' => $validated['delivery_status'],
        ]);

        // The customer is notified by NotifyOrderStatusChange.
        return back()->with('success', 'Order status updated.');
    }

    public function approve(Request $request, Order $order, ApproveOrder $approveOrder)
    {
        $this->authorize('manage', $order);

        $request->validate(['fulfilled_by' => ['nullable', Rule::enum(FulfilledBy::class)]]);

        try {
            $approveOrder->handle($order, $request->enum('fulfilled_by', FulfilledBy::class));
        } catch (OrderStateException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['stripe' => 'Failed to capture the payment. Please try again.']);
        }

        return back()->with('success', 'Order received successfully and payment confirmed.');
    }

    public function reject(Order $order, RejectOrder $rejectOrder)
    {
        $this->authorize('manage', $order);

        try {
            $rejectOrder->handle($order);
        } catch (OrderStateException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['stripe' => 'Failed to cancel the payment. Please try again.']);
        }

        return back()->with('success', 'Payment canceled successfully!');
    }

    public function shipping()
    {
        $business = auth()->user()->business;

        return view('dashboard.orders.shipping', compact('business'));
    }

    public function updateShipping(Request $request)
    {
        $request->validate([
            'shipping_type' => ['required', Rule::enum(ShippingType::class)],
            'flat_rate' => 'nullable|numeric|min:0',
            'per_km_rate' => 'nullable|numeric|min:0',
            'per_km_unit' => 'nullable|numeric|min:1',
            'price_per_kg' => 'nullable|numeric|min:0',
            'supports_delivery' => 'nullable|boolean',
            'supports_pickup' => 'nullable|boolean',
        ]);

        $business = auth()->user()->business;
        $business->update([
            'shipping_type' => $request->shipping_type,
            'flat_rate' => $request->flat_rate,
            'per_km_rate' => $request->per_km_rate,
            'per_km_unit' => $request->per_km_unit,
            'price_per_kg' => $request->price_per_kg ?? 0,
            'supports_delivery' => $request->has('supports_delivery'),
            'supports_pickup' => $request->has('supports_pickup'),
        ]);

        return redirect()->route('dashboard.orders.shipping')->with('success', 'Shipping settings updated successfully!');
    }
}
