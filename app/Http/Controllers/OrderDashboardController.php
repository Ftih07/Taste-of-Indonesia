<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ApproveOrder;
use App\Actions\Orders\OrderStateException;
use App\Actions\Orders\RejectOrder;
use App\Enums\DeliveryStatus;
use App\Enums\OrdersActivation;
use App\Enums\ShippingType;
use App\Helpers\NotificationHelper;
use App\Models\Chat;
use App\Models\Order;
use App\Models\ProductOption;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderDashboardController extends Controller
{
    public function index()
    {
        $business = Auth::user()->business;

        if ($business->orders_status === OrdersActivation::NotRequested->value) {
            return view('dashboard.orders.request', compact('business'));
        }

        if ($business->orders_status === OrdersActivation::Pending->value) {
            return view('dashboard.orders.pending', compact('business'));
        }

        if ($business->orders_status === OrdersActivation::Approved->value) {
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

        if ($business->orders_status === OrdersActivation::Rejected->value) {
            return view('dashboard.orders.rejected', compact('business'));
        }
    }

    public function show($id)
    {
        $business = Auth::user()->business;

        $order = Order::with([
            'user',
            'items.product',
        ])->where('business_id', $business->id)
            ->findOrFail($id);

        // Decode options dan ambil nama dari ProductOption, simpan di property baru untuk view
        foreach ($order->items as $item) {
            if (is_string($item->options)) {
                $options = json_decode($item->options, true);
            } else {
                $options = $item->options ?? [];
            }

            $processedOptions = [];

            foreach ($options as $group) {
                $groupItems = [];

                if (! empty($group['selected']) && is_array($group['selected'])) {
                    foreach ($group['selected'] as $selected) {
                        $option = ProductOption::find($selected['id']);
                        if ($option) {
                            $groupItems[] = [
                                'name' => $option->name,
                                'price' => $selected['price'] ?? $option->price,
                            ];
                        }
                    }
                }

                $group['items'] = $groupItems;
                $processedOptions[] = $group;
            }

            // Simpan ke property baru untuk view
            $item->options_for_view = $processedOptions;
        }

        $allowedStatuses = array_map(fn (DeliveryStatus $status) => $status->value, DeliveryStatus::sellerSettable());

        return view('dashboard.orders.show', compact('business', 'order', 'allowedStatuses'));
    }

    public function requestActivation(Request $request)
    {
        $business = Auth::user()->business;
        $business->update([
            'orders_status' => 'pending',
        ]);

        return redirect()->route('dashboard.orders')->with('success', 'Orders activation request has been submitted. Awaiting admin approval.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorize('manage', $order);

        // Status yang diizinkan untuk seller

        $validated = $request->validate([
            'delivery_status' => ['required', Rule::enum(DeliveryStatus::class)->only(DeliveryStatus::sellerSettable())],
        ]);

        $order->update([
            'delivery_status' => $validated['delivery_status'],
        ]);

        $statusText = ucfirst(str_replace('_', ' ', $validated['delivery_status']));

        // === Kirim pesan otomatis ke chat ===
        $chat = Chat::where(function ($q) use ($order) {
            $q->where('user_one_id', $order->user_id)
                ->where('user_two_id', $order->business->user_id);
        })->orWhere(function ($q) use ($order) {
            $q->where('user_two_id', $order->user_id)
                ->where('user_one_id', $order->business->user_id);
        })->first();

        if ($chat) {
            ChatService::sendMessage(
                $chat->id,
                auth()->id(),
                "Hey mate, order #{$order->order_number} just changed - it's now {$statusText}.",
                'system'
            );
            $chat->touch();
        }

        NotificationHelper::send(
            $order->user_id,
            'Order Status',
            "Good news! Order #{$order->order_number} is now: {$statusText}",
            route('orders.index', $order->id)
        );

        return redirect()->route('dashboard.orders')
            ->with('success', 'Order status updated successfully.');
    }

    public function approve(Order $order, ApproveOrder $approveOrder)
    {
        $this->authorize('manage', $order);

        try {
            $approveOrder->handle($order);
        } catch (OrderStateException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['stripe' => 'Failed to capture the payment. Please try again.']);
        }

        $sellerId = $order->business->user_id;
        $chat = ChatService::getOrCreateChat($order->user_id, $sellerId, $order->business_id);
        ChatService::sendMessage(
            $chat->id,
            $sellerId,
            "Hi there! Thanks for your order. It's confirmed and we're working on it now.",
            'system'
        );

        NotificationHelper::send(
            $order->user_id,
            'All Good!',
            "Your order #{$order->order_number} is locked in and we're getting it sorted now.",
            route('orders.index')
        );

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

        NotificationHelper::send(
            $order->user_id,
            'Order Cancelled',
            "Heads up - order #{$order->order_number} didn't go through. The hold on your card has been released.",
            route('orders.index')
        );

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
