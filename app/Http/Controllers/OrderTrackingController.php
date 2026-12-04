<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Order;
use App\Models\ProductOption;
use App\Models\Testimonial;
use App\Models\TestimonialImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderTrackingController extends Controller
{
    // semua order user
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = $user->orders()
            ->whereHas('payment', function ($q) {
                $q->where('status', '!=', 'incomplete');
            })
            ->with(['items.product', 'payment']); // tambahin payment biar gampang filter

        // 🔎 Filter Delivery Status
        if ($request->filled('status')) {
            $query->where('delivery_status', $request->status);
        }

        // 🔎 Filter Date From
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        // 🔎 Filter Date To
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // 🔎 Filter Product (nama product)
        if ($request->filled('product')) {
            $query->whereHas('items.product', function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->product}%");
            });
        }

        // 🔎 Filter Delivery Option (pickup / delivery)
        if ($request->filled('delivery_option')) {
            $query->where('delivery_option', $request->delivery_option);
        }

        // 🔎 Filter Payment Status (paid / unpaid / refund)
        if ($request->filled('payment_status')) {
            $query->whereHas('payment', function ($q) use ($request) {
                $q->where('status', $request->payment_status);
            });
        }

        // 🔎 Filter Order Number (search)
        if ($request->filled('order_number')) {
            $query->where('order_number', 'like', "%{$request->order_number}%");
        }

        // 🔥 Ambil hasil dengan pagination
        $orders = $query->latest()->paginate(10)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    // tracking spesifik order
    public function tracking(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        // decode options sama kayak sebelumnya...
        foreach ($order->items as $item) {
            $options = is_string($item->options)
                ? json_decode($item->options, true)
                : ($item->options ?? []);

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

            $item->options_for_view = $processedOptions;
        }

        return view('orders.tracking', compact('order'));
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

        if ($order->delivery_status !== 'delivered') {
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
