<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Events;
use App\Models\FoodCategory;
use App\Models\Gallery;
use App\Models\News;
use App\Models\QnA;
use App\Models\Type;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // Display the 'show' view

    // Display the home page with filtered businesses
    public function home(Request $request)
    {
        $galleries = Gallery::all();
        $qna = QnA::all();
        $types = Type::all();

        // Get type filter from request (default: 'all')
        $typeFilter = $request->get('type', 'all');

        // Ambil yang approved dulu (acak)
        $approvedBusinesses = Business::with('testimonials', 'type')
            ->when($typeFilter !== 'all', function ($query) use ($typeFilter) {
                $query->whereHas('type', function ($q) use ($typeFilter) {
                    $q->where('title', $typeFilter);
                });
            })
            ->where('orders_status', 'approved')
            ->inRandomOrder()
            ->take(6)
            ->get();

        // Kalau kurang dari 6, ambil sisanya dari yang lain (acak)
        if ($approvedBusinesses->count() < 6) {
            $remaining = 6 - $approvedBusinesses->count();

            $otherBusinesses = Business::with('testimonials', 'type')
                ->when($typeFilter !== 'all', function ($query) use ($typeFilter) {
                    $query->whereHas('type', function ($q) use ($typeFilter) {
                        $q->where('title', $typeFilter);
                    });
                })
                ->where('orders_status', '!=', 'approved')
                ->inRandomOrder()
                ->take($remaining)
                ->get();

            // gabungkan hasilnya
            $businesses = $approvedBusinesses->concat($otherBusinesses);
        } else {
            $businesses = $approvedBusinesses;
        }

        // Hitung rata-rata rating untuk masing-masing bisnis
        foreach ($businesses as $business) {
            $business->average_rating = $business->testimonials->avg('rating') ?? 0;
        }

        $events = Events::where('end_time', '>', Carbon::now('Australia/Melbourne'))->get();
        $news = News::where('status', 'published')->latest()->take(6)->get();

        return view('home', compact('galleries', 'qna', 'businesses', 'types', 'typeFilter', 'events', 'news'));
    }

    // Get nearby businesses based on latitude and longitude
    public function getNearbyBusinesses(Request $request)
    {
        $latitude = $request->query('lat');
        $longitude = $request->query('lng');
        $radius = $request->query('radius', 10); // default 10 km

        $query = Business::with(['type', 'testimonials', 'galleries']);

        // Jika ada lat/lng, filter berdasarkan jarak
        if ($latitude && $longitude) {
            $query->selectRaw('
            *, (6371 * acos(
                cos(radians(?)) * cos(radians(latitude)) 
                * cos(radians(longitude) - radians(?)) 
                + sin(radians(?)) * sin(radians(latitude))
            )) AS distance', [$latitude, $longitude, $latitude])
                ->having('distance', '<', $radius) // radius dalam KM
                ->orderBy('distance');
        }

        // Kalau tidak ada lat/lng → ambil semua bisnis (tanpa filter jarak)
        $businesses = $query->get()->map(function ($business) {
            return [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'latitude' => $business->latitude,
                'longitude' => $business->longitude,
                'type' => [
                    'id' => optional($business->type)->id,
                    'title' => optional($business->type)->title ?? 'N/A',
                ],
                'average_rating' => round($business->testimonials->avg('rating') ?? 0, 1),
                'total_responses' => $business->testimonials->count(),
                'orders_status' => $business->orders_status, // << tambahkan ini
                'galleries' => $business->galleries->map(fn ($gallery) => [
                    'title' => $gallery->title,
                    'image' => asset('storage/'.$gallery->image),
                ]),
            ];
        });

        return response()->json($businesses);
    }

    // Display businesses filtered by category, type, keyword, country, and city
    /**
     * Directory of shops and restaurants with server-side filters.
     */
    public function storeandrestaurant(Request $request)
    {
        $filled = fn (string $key) => $request->filled($key) && $request->query($key) !== 'all';

        $businesses = Business::query()
            ->with('type')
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
            'cities' => Business::whereNotNull('city')->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city'),
        ]);
    }
}
