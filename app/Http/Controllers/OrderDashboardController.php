<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ApproveOrder;
use App\Actions\Orders\OrderStateException;
use App\Actions\Orders\RejectOrder;
use App\Enums\FulfilledBy;
use App\Enums\OrdersActivation;
use App\Enums\ShippingType;
use App\Models\Order;
use App\Support\OrderStatusFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderDashboardController extends Controller
{
    public function index()
    {
        $business = Auth::user()->business;

        // Verified businesses can sell; the only other state a seller can be in
        // is "paused by an admin" (orders_status = rejected).
        if ($business->orders_status !== OrdersActivation::Approved->value) {
            return view('dashboard.orders.suspended', compact('business'));
        }

        $ordersQuery = Order::with(['user', 'items.product', 'payment'])
            ->where('business_id', $business->id)
            ->whereHas('payment', function ($q) {
                $q->whereNotIn('status', ['incomplete']);
            })
            ->latest();

        // ==== Apply Filters ====
        if ($status = request('status')) {
            $ordersQuery->where('delivery_status', $status);
        }

        if ($dateFrom = request('date_from')) {
            $ordersQuery->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = request('date_to')) {
            $ordersQuery->whereDate('created_at', '<=', $dateTo);
        }

        if ($orderNumber = request('order_number')) {
            $ordersQuery->where('order_number', 'like', '%'.$orderNumber.'%');
        }

        if ($deliveryOption = request('delivery_option')) {
            $ordersQuery->where('delivery_option', $deliveryOption);
        }

        if ($productName = request('product')) {
            $ordersQuery->whereHas('items.product', function ($q) use ($productName) {
                $q->where('name', 'like', '%'.$productName.'%');
            });
        }

        // Pagination
        $perPage = request('per_page', 10);
        $orders = $ordersQuery->paginate($perPage)->withQueryString();

        return view('dashboard.orders.index', compact('business', 'orders'));
    }

    public function show($id)
    {
        $business = Auth::user()->business;

        $order = Order::with([
            'user',
            'items.product',
        ])->where('business_id', $business->id)
            ->findOrFail($id);

        $allowedStatuses = OrderStatusFlow::values(OrderStatusFlow::forSeller($order));

        return view('dashboard.orders.show', compact('business', 'order', 'allowedStatuses'));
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
        return redirect()->route('dashboard.orders')
            ->with('success', 'Order status updated successfully.');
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
