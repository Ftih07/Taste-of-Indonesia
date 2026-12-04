<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBusinessRequest;
use App\Models\FoodCategory;
use App\Models\QrLink;
use App\Models\Type;
use Illuminate\Support\Facades\Storage;

class DashboardBusinessController extends Controller
{
    //
    public function index()
    {
        $user = auth()->user();
        $business = $user->business;

        if (! $business) {
            return redirect()->route('home')->with('error', 'You don\'t have a business yet.');
        }

        $qrLinks = QrLink::all();
        $types = Type::all();
        $foodCategories = FoodCategory::all();
        $selectedCategories = $business->food_categories ? $business->food_categories->pluck('id')->toArray() : [];

        return view('dashboard.business.index', compact(
            'business',
            'types',
            'foodCategories',
            'selectedCategories',
            'qrLinks'
        ));
    }

    public function update(UpdateBusinessRequest $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (! $business) {
            return redirect()->back()->with('error', 'Business not found.');
        }

        // Tangani open_hours manual dari dua array: open_hours_keys dan open_hours_values
        $existingGalleryIds = $business->galleries()->pluck('id')->toArray();
        $submittedGalleryIds = [];

        foreach ($request->input('gallery_data', []) as $index => $data) {
            $galleryImage = $request->file("gallery_data.$index.image");

            if (! empty($data['id'])) {
                // Update
                $gallery = $business->galleries()->where('id', $data['id'])->first();
                if ($gallery) {
                    $gallery->title = $data['title'];

                    if ($galleryImage) {
                        Storage::disk('public')->delete($gallery->image);
                        $gallery->image = $galleryImage->store('gallery-images', 'public');
                    }

                    $gallery->save();
                    $submittedGalleryIds[] = $gallery->id;
                }
            } else {
                // Create baru
                if ($galleryImage) {
                    $path = $galleryImage->store('gallery-images', 'public');
                    $newGallery = $business->galleries()->create([
                        'title' => $data['title'],
                        'image' => $path,
                    ]);
                    $submittedGalleryIds[] = $newGallery->id;
                }
            }
        }

        // Hapus galeri yang tidak disubmit lagi (berarti dihapus dari form)
        $idsToDelete = array_diff($existingGalleryIds, $submittedGalleryIds);
        $business->galleries()->whereIn('id', $idsToDelete)->get()->each(function ($gallery) {
            Storage::disk('public')->delete($gallery->image);
            $gallery->delete();
        });

        // Validasi input
        $validated = $request->validated();

        // Update kolom biasa
        $business->update([
            'type_id' => $validated['type_id'],
            'name' => $validated['name'],
            'status_mode' => $validated['status_mode'],
            'description' => $validated['description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null, // ✅ ini
            'country' => $validated['country'] ?? null,
            'city' => $validated['city'] ?? null,
            'address' => $validated['address'],
            'location' => $validated['location'],
            'iframe_url' => $validated['iframe_url'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'contact' => $validated['contact'] ?? [], // simpan contact JSON array

            'open_hours' => $request->openHours(),
            'services' => $request->input('services', []),

            'order' => $validated['order'] ?? [],
            'reserve' => $validated['reserve'] ?? [],
            'media_social' => $validated['media_social'] ?? [],
        ]);

        // Sinkronisasi kategori makanan
        $business->food_categories()->sync($validated['food_categories'] ?? []);

        // Upload logo
        if ($request->hasFile('logo')) {
            if ($business->logo) {
                Storage::disk('public')->delete($business->logo);
            }
            $path = $request->file('logo')->store('logos', 'public');
            $business->update(['logo' => $path]);
        }

        // Upload menu
        if ($request->hasFile('menu')) {
            if ($business->menu) {
                Storage::disk('public')->delete($business->menu);
            }
            $menuPath = $request->file('menu')->store('menu', 'public');
            $business->update(['menu' => $menuPath]);
        }

        return redirect()->route('dashboard.business')->with('success', 'Business updated successfully.');
    }
}
