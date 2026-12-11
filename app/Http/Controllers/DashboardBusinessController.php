<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBusinessRequest;
use App\Models\FoodCategory;
use App\Models\Type;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardBusinessController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business;

        if (! $business) {
            return redirect()->route('home')->with('error', 'You don\'t have a business yet.');
        }

        $business->load('galleries', 'food_categories:id', 'qrLink');

        return view('dashboard.business.index', [
            'business' => $business,
            'types' => Type::orderBy('title')->get(['id', 'title']),
            'foodCategories' => FoodCategory::orderBy('title')->get(['id', 'title']),
            // After a failed save, show the hours that were submitted.
            'hours' => self::hoursForForm(old('open_hours_keys')
                ? array_combine(old('open_hours_keys'), array_pad(old('open_hours_values', []), count(old('open_hours_keys')), ''))
                : $business->open_hours),
        ]);
    }

    /**
     * Each weekday as {day, open, from, to, saved} for the opening-hours form.
     * Days missing from the schedule, or marked closed, are closed; entries the
     * form cannot read are shown as typed so the seller can re-enter them.
     *
     * @return list<array{day: string, open: bool, from: string, to: string, saved: string}>
     */
    private static function hoursForForm(mixed $openHours): array
    {
        $hours = is_array($openHours) ? $openHours : [];

        return array_map(function (string $day) use ($hours) {
            $saved = trim((string) ($hours[$day] ?? ''));

            if ($saved !== '' && ! preg_match('/closed|tutup/i', $saved) && preg_match('/(\d{1,2})[.:](\d{2})\s*-\s*(\d{1,2})[.:](\d{2})/', $saved, $m)) {
                return ['day' => $day, 'open' => true, 'from' => sprintf('%02d:%02d', $m[1], $m[2]), 'to' => sprintf('%02d:%02d', $m[3], $m[4]), 'saved' => ''];
            }

            $unreadable = $saved !== '' && ! preg_match('/closed|tutup/i', $saved);

            return ['day' => $day, 'open' => $unreadable || $hours === [], 'from' => '', 'to' => '', 'saved' => $unreadable ? $saved : ''];
        }, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);
    }

    /**
     * List the store on the public site or hide it (it keeps its data; hidden stores take no orders).
     */
    public function visibility(Request $request)
    {
        $business = $request->user()->business;
        abort_if($business === null, 404);

        $published = $request->validate(['is_published' => 'required|boolean'])['is_published'];
        $business->update(['is_published' => (bool) $published]);

        return back()->with('success', $published ? 'Your store is listed again.' : 'Your store is hidden from the public.');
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
                    $gallery->title = $data['title'] ?? '';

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
                        'title' => $data['title'] ?? '',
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
