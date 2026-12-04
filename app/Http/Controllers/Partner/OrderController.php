<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index()
    {
        $partner = auth()->user();

        // Base query
        $ordersQuery = Order::with('items.product')
            ->where('partner_id', $partner->id)
            ->latest();

        // Apply filters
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
            $ordersQuery->where('order_number', $orderNumber);
        }

        if ($deliveryOption = request('delivery_option')) {
            $ordersQuery->where('delivery_option', $deliveryOption);
        }

        if ($productName = request('product')) {
            $ordersQuery->whereHas('items.product', function ($q) use ($productName) {
                $q->where('name', 'like', '%'.$productName.'%');
            });
        }

        $perPage = request('per_page', 10);

        $orders = $ordersQuery
            ->paginate($perPage)
            ->withQueryString();

        return view('partner.orders.index', compact('orders'));
    }

    public function show($id)
    {
        $partner = Auth::user();

        $order = Order::with([
            'user',
            'items.product',
        ])->where('partner_id', $partner->id)
            ->findOrFail($id);

        return view('partner.orders.show', compact('order'));
    }
}
