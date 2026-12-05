<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Activity;
use App\Models\Order;
use App\Models\Testimonial;
use App\Models\TestimonialImage;
use App\Support\OrderStatusFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrderTrackingController extends Controller
{
    /**
     * The customer's orders (only those that reached payment), with filters.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(DeliveryStatus::values())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'product' => ['nullable', 'string', 'max:100'],
            'delivery_option' => ['nullable', Rule::in(['pickup', 'delivery'])],
            'payment_status' => ['nullable', Rule::in([PaymentStatus::Pending->value, PaymentStatus::Paid->value, PaymentStatus::Failed->value])],
            'order_number' => ['nullable', 'string', 'max:50'],
        ]);

        $placed = fn () => Auth::user()->orders()
            ->whereHas('payment', fn ($q) => $q->where('status', '!=', PaymentStatus::Incomplete->value));

        $orders = $placed()
            ->with(['items.product', 'business:id,name', 'testimonial:id,order_id'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('delivery_status', $status))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['product'] ?? null, fn ($q, $name) => $q->whereHas('items.product', fn ($p) => $p->where('name', 'like', "%{$name}%")))
            ->when($filters['delivery_option'] ?? null, fn ($q, $option) => $q->where('delivery_option', $option))
            ->when($filters['payment_status'] ?? null, fn ($q, $status) => $q->whereHas('payment', fn ($p) => $p->where('status', $status)))
            ->when($filters['order_number'] ?? null, fn ($q, $number) => $q->where('order_number', 'like', "%{$number}%"))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        // Counts cover all of the customer's orders, not just the current page.
        $counts = $placed()->toBase()
            ->selectRaw('delivery_status, count(*) as total')
            ->groupBy('delivery_status')
            ->pluck('total', 'delivery_status');

        return view('orders.index', [
            'orders' => $orders,
            'hasOrders' => $counts->isNotEmpty(),
            'stats' => [
                'pending' => (int) ($counts['waiting'] ?? 0),
                'processing' => (int) (($counts['confirmed'] ?? 0) + ($counts['assigned'] ?? 0)),
                'on_delivery' => (int) ($counts['on_delivery'] ?? 0),
                'delivered' => (int) ($counts['delivered'] ?? 0),
            ],
        ]);
    }

    public function tracking(Order $order)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        $order->load(['items.product', 'business', 'pickupBusiness', 'partner', 'payment', 'refunds', 'testimonial:id,order_id']);

        return view('orders.tracking', [
            'order' => $order,
            'timeline' => OrderStatusFlow::timeline($order),
        ]);
    }

    public function storeReview(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'rating' => 'required|integer|min:1|max:5',
            'description' => 'required|string|max:2000',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|max:2048',
        ]);

        // Only the customer who placed the order can review it, and only once it was delivered.
        $order = Order::with('testimonial')
            ->where('user_id', Auth::id())
            ->findOrFail($request->integer('order_id'));

        if ($order->delivery_status !== DeliveryStatus::Delivered) {
            return back()->with('error', 'You can review an order once it has been delivered.');
        }

        // Cegah review ganda
        if ($order->testimonial) {
            return back()->with('error', 'This order has already been reviewed.');
        }

        $testimonial = Testimonial::create([
            'order_id' => $request->order_id,
            'business_id' => $order->business_id,
            'user_id' => auth()->id(),
            'name' => auth()->user()->name,
            'description' => $request->description,
            'rating' => $request->rating,
            'publishedAtDate' => now(),
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('testimonials', 'public');
                TestimonialImage::create([
                    'testimonial_id' => $testimonial->id,
                    'image_path' => $path,
                ]);
            }
        }

        Activity::create([
            'business_id' => $order->business_id,
            'type' => 'testimonial',
            'title' => 'New Verified Review',
            'description' => "{$request->user()->name} reviewed order #{$order->order_number} with rating {$request->rating}.",
        ]);

        return back()->with('success', 'Thank you! Your review has been submitted successfully.');
    }
}
