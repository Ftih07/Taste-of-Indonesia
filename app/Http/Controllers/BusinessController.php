<?php

namespace App\Http\Controllers;

use App\Enums\OrdersActivation;
use App\Helpers\NotificationHelper;
use App\Models\Business;
use App\Models\Product;
use App\Models\Testimonial;
use App\Models\Type;
use Illuminate\Http\Request; // tambahkan di atas

class BusinessController extends Controller
{
    /**
     * The store page: menu, information and reviews in one place.
     */
    public function show(string $slug, Request $request)
    {
        $business = Business::with([
            'type', 'galleries', 'food_categories', 'categories',
            'products' => fn ($query) => $query->with('optionGroups.options', 'categories')->orderByDesc('is_sell')->orderBy('name'),
        ])->where('slug', $slug)->firstOrFail();

        $menu = $business->products->map(fn (Product $product) => [
            'id' => $product->id,
            'name' => $product->name,
            // Admin-entered descriptions are rich text; the menu shows plain text.
            'description' => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], ' ', (string) $product->desc)), ENT_QUOTES | ENT_HTML5))),
            'price' => (float) $product->price,
            'image' => $product->image ? asset('storage/'.$product->image) : null,
            'available' => $product->is_sell && $product->stock > 0,
            'categories' => $product->categories->pluck('id')->all(),
            'groups' => $product->optionGroups->map(fn ($group) => [
                'id' => $group->id,
                'name' => $group->name,
                'required' => (bool) $group->is_required,
                'max' => (int) $group->max_selection,
                'options' => $group->options->map(fn ($option) => [
                    'id' => $option->id, 'name' => $option->name, 'price' => (float) $option->price,
                ])->values(),
            ])->values(),
        ])->values();

        $reviews = Testimonial::with('images', 'replier:id,name')
            ->where('business_id', $business->id)
            ->when($request->integer('rating'), fn ($query, $rating) => $query->where('rating', $rating))
            ->orderBy('created_at', $request->query('order') === 'oldest' ? 'asc' : 'desc')
            ->get();

        $ratings = Testimonial::where('business_id', $business->id)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $otherBusinesses = Business::with('type')
            ->where('id', '!=', $business->id)
            ->where('type_id', $business->type_id)
            ->orderByRaw("CASE WHEN orders_status = 'approved' THEN 0 ELSE 1 END")
            ->inRandomOrder()
            ->take(3)
            ->get();

        return view('business.show', [
            'business' => $business,
            'menu' => $menu,
            'reviews' => $reviews,
            'ratings' => $ratings,
            'ratingCount' => $ratings->sum(),
            'ratingAverage' => $ratings->sum() > 0 ? $ratings->map(fn ($total, $rating) => $total * $rating)->sum() / $ratings->sum() : null,
            'ordering' => $this->orderingState($business),
            'otherBusinesses' => $otherBusinesses,
        ]);
    }

    /**
     * The menu used to be a separate page; it is now a tab of the store page.
     */
    public function menu(string $slug)
    {
        return redirect()->to(route('business.show', $slug).'#menu', 301);
    }

    /**
     * Whether customers can order online right now, and if not, why.
     *
     * @return array{available: bool, message: ?string}
     */
    private function orderingState(Business $business): array
    {
        $message = match (true) {
            $business->orders_status !== OrdersActivation::Approved->value => 'This business doesn\'t take online orders on Taste of Indonesia yet. Contact them directly to order.',
            ! $business->supports_delivery && ! $business->supports_pickup => 'Online ordering isn\'t set up for this business yet.',
            ! $business->is_open => 'Closed right now — you can browse the menu and order when they open.',
            default => null,
        };

        return ['available' => $message === null, 'message' => $message];
    }

    public function create()
    {
        $types = Type::all();

        return view('business.register', compact('types'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type_id' => 'required|exists:types,id',
            'description' => 'nullable|string',
            'country' => 'nullable|string',
            'city' => 'nullable|string',
            'address' => 'nullable|string',
            'location' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $logoPath = $request->hasFile('logo')
            ? $request->file('logo')->store('logos', 'public')
            : null;

        Business::create([
            'user_id' => auth()->id(),
            'type_id' => $request->type_id, // ⬅️ ini penting agar relasinya tersimpan
            'name' => $request->name,
            'description' => $request->description,
            'country' => $request->country,
            'city' => $request->city,
            'address' => $request->address,
            'location' => $request->location,
            'logo' => $logoPath,
            'is_verified' => false,
        ]);

        NotificationHelper::send(
            auth()->id(),
            'Your business is awaiting verification',
            'Our team will verify your business shortly.',
            route('dashboard')
        );

        return redirect()->route('home')->with('success', 'Business submitted for verification!');
    }

    public function destroy()
    {
        $business = auth()->user()->business;

        if (! $business) {
            return redirect()->back()->with('error', 'You don\'t have a business to delete.');
        }

        $business->delete(); // Akan trigger BusinessObserver

        return redirect()->route('home')->with('success', 'Your business has been deleted.');
    }
}
