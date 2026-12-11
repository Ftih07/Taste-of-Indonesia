<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function getCart(Request $request)
    {
        $businessId = $request->query('business_id');

        $query = CartItem::with('product', 'cart.business')
            ->whereHas('cart', function ($q) use ($businessId) {
                $q->where('user_id', Auth::id());
                if ($businessId) {
                    $q->where('business_id', $businessId);
                }
            });

        $items = $query->get()->map(fn (CartItem $item) => [
            'id' => $item->id,
            'quantity' => $item->quantity,
            'note' => $item->note,
            'unit_price' => $item->unit_price,
            'total_price' => $item->total_price,
            'options' => collect($item->options ?? [])
                ->flatMap(fn ($group) => collect($group['selected'] ?? [])->pluck('name'))
                ->filter()
                ->values(),
            'product' => [
                'id' => $item->product->id,
                'name' => $item->product->name,
                'image_url' => $item->product->image
                    ? asset('storage/'.$item->product->image)
                    : asset('assets/images/logo/logo.png'),
            ],
            'business' => [
                'id' => $item->cart->business->id,
                'name' => $item->cart->business->name,
                'checkout_url' => route('checkout.show', $item->cart->business_id),
            ],
        ]);

        return response()->json([
            'success' => true,
            'cart' => $items,
            'cart_count' => $items->count(),
        ]);
    }

    public function add(Request $request, CartPricingService $pricing)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'business_id' => 'required|integer|exists:businesses,id',
            'quantity' => 'required|integer|min:1|max:100',
            'note' => 'nullable|string|max:500',
            'preference_if_unavailable' => 'nullable|string|max:255',
            'options' => 'nullable|json',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if ($product->business_id !== (int) $validated['business_id']) {
            return response()->json([
                'success' => false,
                'message' => 'This product does not belong to the selected business.',
            ], 422);
        }

        if (! $product->is_sell) {
            return response()->json([
                'success' => false,
                'message' => 'This product is not available for sale.',
            ], 400);
        }

        if (! $product->business?->takes_online_orders) {
            return response()->json([
                'success' => false,
                'message' => 'This store is not taking online orders right now.',
            ], 400);
        }

        $cart = Cart::firstOrCreate([
            'user_id' => Auth::id(),
            'business_id' => $product->business_id,
        ]);

        // Prices come from the database; the client only chooses option ids.
        $line = $pricing->price($product, 1, $validated['options'] ?? null);

        $existingItem = $cart->items()
            ->where('product_id', $product->id)
            ->get()
            ->first(fn (CartItem $item) => $item->options == $line->options);

        $quantity = $validated['quantity'] + ($existingItem->quantity ?? 0);

        if ($product->stock < $quantity) {
            return response()->json([
                'success' => false,
                'message' => "Only {$product->stock} stock left for {$product->name}.",
            ], 400);
        }

        $item = $existingItem ?? new CartItem(['cart_id' => $cart->id, 'product_id' => $product->id]);
        $item->fill([
            'quantity' => $quantity,
            'unit_price' => $line->unitPrice,
            'total_price' => round($line->totalPrice * $quantity, 2),
            'options' => $line->options,
        ]);

        if (! empty($validated['note'])) {
            $item->note = $validated['note'];
        }

        if (! empty($validated['preference_if_unavailable'])) {
            $item->preference_if_unavailable = $validated['preference_if_unavailable'];
        }

        $item->save();
        $item->load('product');

        return response()->json([
            'success' => true,
            'message' => $existingItem ? 'Cart item quantity updated.' : 'Product added to cart!',
            'cart_count' => $cart->items()->count(),
            'item' => $item,
        ]);
    }

    public function update(Request $request, $rowId, CartPricingService $pricing)
    {
        $item = CartItem::with('cart', 'product')->findOrFail((int) $rowId);

        if ($item->cart->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'note' => 'nullable|string|max:500',
            'preference_if_unavailable' => 'nullable|string|max:255',
            'options' => 'nullable|json',
            'quantity' => 'nullable|integer|min:1|max:100',
        ]);

        $quantity = $validated['quantity'] ?? $item->quantity;

        if ($item->product->stock < $quantity) {
            return response()->json([
                'success' => false,
                'message' => "Only {$item->product->stock} stock left for {$item->product->name}.",
            ], 400);
        }

        $line = $pricing->price(
            $item->product,
            $quantity,
            array_key_exists('options', $validated) ? $validated['options'] : $item->options,
        );

        $item->fill([
            'quantity' => $quantity,
            'unit_price' => $line->unitPrice,
            'total_price' => $line->totalPrice,
            'options' => $line->options,
        ]);

        // array_key_exists: an emptied note arrives as null and must clear it.
        if (array_key_exists('note', $validated)) {
            $item->note = $validated['note'];
        }

        if (array_key_exists('preference_if_unavailable', $validated)) {
            $item->preference_if_unavailable = $validated['preference_if_unavailable'];
        }

        $item->save();

        return response()->json(['success' => true, 'message' => 'Cart item updated successfully']);
    }

    public function getCartItem($rowId)
    {
        $item = CartItem::with('product.optionGroups.options')->findOrFail($rowId);

        if ($item->cart->user_id !== auth()->id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $product = $item->product;

        // Tambahin URL gambar (fallback kalau kosong)
        $product->image_url = $product->image
            ? asset('storage/'.$product->image) // kalau disimpan di storage/app/public
            : asset('images/default-food.png');

        // Format all option groups with options sesuai kebutuhan frontend
        $allOptionGroups = $product->optionGroups->map(function ($group) {
            return [
                'group_id' => $group->id,
                'group_name' => $group->name,
                'max_selection' => $group->max_selection,
                'is_required' => (bool) $group->is_required,
                'options' => $group->options->map(function ($option) {
                    return [
                        'id' => $option->id,
                        'name' => $option->name,
                        'price' => $option->price ?? 0,
                    ];
                })->toArray(),
            ];
        })->toArray();

        return response()->json([
            'success' => true,
            'cart_item' => $item,
            'all_option_groups' => $allOptionGroups,
        ]);
    }

    public function remove($rowId)
    {
        $item = CartItem::findOrFail($rowId);

        if ($item->cart->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart',
            'cart_count' => CartItem::whereHas('cart', function ($q) {
                $q->where('user_id', Auth::id());
            })->count(),
        ]);
    }

    public function validateCart($businessId)
    {
        $business = Business::findOrFail($businessId);

        // Cek apakah bisnis sedang buka
        if (! $business->is_open) {
            return response()->json([
                'success' => false,
                'message' => 'This business is currently closed.',
            ], 400);
        }

        // Ambil semua item cart user untuk bisnis ini
        $cartItems = CartItem::whereHas('cart', function ($q) use ($businessId) {
            $q->where('user_id', Auth::id())
                ->where('business_id', $businessId);
        })->with('product')->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty.',
            ], 400);
        }

        // Cek apakah semua produk masih dijual
        foreach ($cartItems as $item) {
            if (! $item->product->is_sell) {
                return response()->json([
                    'success' => false,
                    'message' => "Product {$item->product->name} is no longer available.",
                ], 400);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Cart is valid.',
        ]);
    }
}
