<?php

namespace App\Http\Controllers;

use App\Helpers\NotificationHelper;
use App\Models\Business;
use App\Models\CartItem;
use App\Models\Testimonial;
use App\Models\Type;
use Illuminate\Http\Request; // tambahkan di atas
use Illuminate\Support\Facades\DB;

class BusinessController extends Controller
{
    /**
     * Display business details, type, and testimonials.
     */
    public function show($slug, Request $request)
    {
        // Ambil business berdasarkan slug + relasi
        $business = Business::with([
            'type',
            'testimonials.testimonial_user',
            'food_categories',
            'products.optionGroups.options',
            'products.categories',
        ])->where('slug', $slug)->firstOrFail();

        $types = Type::all();
        $typeFilter = $request->get('type', 'all');

        $otherBusinesses = Business::with('type')
            ->when($typeFilter !== 'all', function ($query) use ($typeFilter) {
                if ($typeFilter === 'null') {
                    $query->whereNull('type_id');
                } else {
                    $query->whereHas('type', function ($q) use ($typeFilter) {
                        $q->where('title', $typeFilter);
                    });
                }
            })
            ->where('id', '!=', $business->id)
            ->whereNotNull('slug')
            // Prioritaskan orders_status 'approved' (open order)
            ->orderByRaw("CASE WHEN orders_status = 'approved' THEN 0 ELSE 1 END")
            // Acak dalam tiap grup status supaya tidak monoton
            ->orderBy(DB::raw('RAND()'))
            ->take(3)
            ->get();

        // Retrieve testimonials based on rating & order filters
        $ratingFilter = $request->get('rating');
        $sortOrder = $request->get('order', 'newest');

        $testimonialsQuery = Testimonial::where('business_id', $business->id);

        if ($ratingFilter) {
            $testimonialsQuery->where('rating', $ratingFilter);
        }

        $testimonials = $testimonialsQuery
            ->orderBy('created_at', $sortOrder === 'newest' ? 'desc' : 'asc')
            ->get();

        // Ambil semua menu + option data (sama seperti di function menu)
        $menus = $business->products()
            ->with(['optionGroups.options', 'categories'])
            ->latest()
            ->get()
            ->map(function ($menu) {
                $menu->option_data = $menu->optionGroups->map(function ($group) {
                    return [
                        'group_name' => $group->name,
                        'max_selection' => $group->max_selection,
                        'is_required' => (bool) $group->is_required,
                        'options' => $group->options->map(function ($option) {
                            return [
                                'id' => $option->id,
                                'name' => $option->name,
                                'price' => $option->price,
                            ];
                        }),
                    ];
                });

                return $menu;
            });

        $latestMenus = $business->products()
            ->with(['optionGroups.options', 'categories'])
            ->orderByDesc('is_sell') // Prioritas available dulu
            ->orderByDesc('stock')   // Lalu stok paling banyak
            ->inRandomOrder()        // Sisanya acak
            ->take(6)
            ->get();

        return view('business.show', compact(
            'business',
            'types',
            'otherBusinesses',
            'typeFilter',
            'testimonials',
            'ratingFilter',
            'sortOrder',
            'latestMenus',
            'menus'
        ));
    }

    public function menu($slug)
    {
        $business = Business::with([
            'products.optionGroups.options',
            'products.categories',
        ])->where('slug', $slug)->firstOrFail();

        $menus = $business->products()
            ->with(['optionGroups.options', 'categories'])
            ->latest()
            ->get()
            ->map(function ($menu) {
                $menu->option_data = $menu->optionGroups->map(function ($group) {
                    return [
                        'group_name' => $group->name,
                        'max_selection' => $group->max_selection,
                        'is_required' => (bool) $group->is_required,
                        'options' => $group->options->map(function ($option) {
                            return [
                                'id' => $option->id,
                                'name' => $option->name,
                                'price' => $option->price,
                            ];
                        }),
                    ];
                });

                return $menu;
            });

        // Products already in this customer's cart for *this* business.
        $cartMenuIds = auth()->check()
            ? CartItem::whereHas('cart', fn ($query) => $query->where('user_id', auth()->id())->where('business_id', $business->id))
                ->pluck('product_id')
                ->all()
            : [];

        return view('business.menu', compact('business', 'menus', 'cartMenuIds'));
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
