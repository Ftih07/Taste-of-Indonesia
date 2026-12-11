<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Events;
use App\Models\FoodCategory;
use App\Models\Gallery;
use App\Models\GalleryBusiness;
use App\Models\News;
use App\Models\QnA;
use App\Models\Type;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // Display the 'show' view

    // Display the home page with filtered businesses
    public function home()
    {
        $featured = Business::published()
            ->with('type', 'galleries')
            ->withAvg('testimonials', 'rating')
            ->withCount('testimonials')
            ->orderByRaw("CASE WHEN orders_status = 'approved' AND (supports_delivery = 1 OR supports_pickup = 1) THEN 0 ELSE 1 END")
            ->inRandomOrder()
            ->take(6)
            ->get();

        return view('home', [
            'featured' => $featured,
            'events' => Events::where('end_time', '>', now())->orderBy('start_time')->take(3)->get(),
            'news' => News::where('status', 'published')->latest('date_published')->take(3)->get(),
            'galleries' => Gallery::latest()->take(8)->get(),
            'faqs' => QnA::all(),
            'counts' => [
                'places' => Business::published()->count(),
                'orderable' => Business::takingOnlineOrders()->count(),
                'cities' => Business::published()->whereNotNull('city')->where('city', '!=', '')->distinct()->count('city'),
            ],
        ]);
    }

    // Get nearby businesses based on latitude and longitude
    /**
     * Businesses within a radius of a point, nearest first (JSON for the home page).
     */
    /**
     * Every business with coordinates, for the home page map (clustered on
     * the client). One query: the cover photo comes from a subquery.
     */
    public function mapBusinesses()
    {
        $businesses = Business::published()
            ->with('type:id,title')
            ->withAvg('testimonials', 'rating')
            ->withCount('testimonials')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->addSelect(['cover' => GalleryBusiness::select('image')
                ->whereColumn('business_id', 'businesses.id')
                ->orderBy('id')
                ->limit(1)])
            ->get();

        return response()->json($businesses->map(fn (Business $business) => [
            'id' => $business->id,
            'name' => $business->name,
            'url' => route('business.show', $business->slug),
            'lat' => (float) $business->latitude,
            'lng' => (float) $business->longitude,
            'type' => $business->type?->title,
            'city' => $business->city,
            'image' => ($image = $business->getAttribute('cover') ?: $business->logo) ? asset('storage/'.$image) : null,
            'rating' => $business->getAttribute('testimonials_avg_rating') ? round((float) $business->getAttribute('testimonials_avg_rating'), 1) : null,
            'reviews' => (int) $business->getAttribute('testimonials_count'),
            'takes_online_orders' => $business->takes_online_orders,
        ]))->header('Cache-Control', 'public, max-age=300');
    }

    public function getNearbyBusinesses(Request $request)
    {
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'radius' => 'nullable|integer|min:1|max:100',
        ]);

        $businesses = Business::published()
            ->with('type')
            ->withAvg('testimonials', 'rating')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->selectRaw('businesses.*, (6371 * acos(least(1, cos(radians(?)) * cos(radians(latitude))
                * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))) AS distance_km',
                [$validated['lat'], $validated['lng'], $validated['lat']])
            ->having('distance_km', '<=', $validated['radius'] ?? 25)
            ->orderBy('distance_km')
            ->take(12)
            ->get();

        return response()->json($businesses->map(fn (Business $business) => [
            'name' => $business->name,
            'url' => route('business.show', $business->slug),
            'type' => $business->type?->title,
            'city' => $business->city,
            'distance_km' => round((float) $business->getAttribute('distance_km'), 1),
            'rating' => $business->getAttribute('testimonials_avg_rating') ? round((float) $business->getAttribute('testimonials_avg_rating'), 1) : null,
            'takes_online_orders' => $business->takes_online_orders,
        ]));
    }

    // Display businesses filtered by category, type, keyword, country, and city
    /**
     * Directory of shops and restaurants with server-side filters.
     */
    public function storeandrestaurant(Request $request)
    {
        $filled = fn (string $key) => $request->filled($key) && $request->query($key) !== 'all';

        $businesses = Business::published()
            ->with('type', 'galleries')
            ->withAvg('testimonials', 'rating')
            ->withCount('testimonials')
            ->when($filled('type'), fn ($q) => $q->whereHas('type', fn ($t) => $t->where('title', $request->query('type'))))
            ->when($filled('category'), fn ($q) => $q->whereHas('food_categories', fn ($c) => $c->where('title', $request->query('category'))))
            ->when($filled('city'), fn ($q) => $q->where('city', $request->query('city')))
            ->when($request->boolean('orders_online') || $request->query('orders_status') === 'approved',
                fn ($q) => $q->takingOnlineOrders())
            ->when($request->filled('keyword'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->query('keyword').'%')
                ->orWhere('city', 'like', '%'.$request->query('keyword').'%')))
            ->when($request->query('sort') === 'rating',
                fn ($q) => $q->orderByDesc('testimonials_avg_rating'),
                fn ($q) => $q->orderByRaw("CASE WHEN orders_status = 'approved' AND (supports_delivery = 1 OR supports_pickup = 1) THEN 0 ELSE 1 END")->orderBy('name'))
            ->paginate(12)
            ->withQueryString();

        return view('store-and-restaurant', [
            'businesses' => $businesses,
            'types' => Type::orderBy('title')->pluck('title'),
            'categories' => FoodCategory::orderBy('title')->pluck('title'),
            'cities' => Business::published()->whereNotNull('city')->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city'),
        ]);
    }
}
