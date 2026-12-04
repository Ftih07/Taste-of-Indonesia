<?php

namespace App\Http\Controllers\Dashboard;

use App\Helpers\NotificationHelper;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Testimonial;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TestimonialController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $business = auth()->user()->business;

        if (! $business) {
            return redirect()->route('dashboard')->with('error', 'Business not found.');
        }

        $unanswered = $request->query('filter') === 'unanswered';

        $testimonials = Testimonial::where('business_id', $business->id)
            ->with([
                'user:id,name',
                'images',
                'replier:id,name',
                'order.items.product' => fn ($q) => $q->withTrashed()->select('id', 'name'),
            ])
            ->withCount('likes')
            ->when($unanswered, fn ($q) => $q->whereNull('reply'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $ratings = Testimonial::where('business_id', $business->id)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return view('dashboard.testimonial.index', [
            'business' => $business,
            'testimonials' => $testimonials,
            'ratings' => $ratings,
            'unanswered' => $unanswered,
            'unansweredCount' => Testimonial::where('business_id', $business->id)->whereNull('reply')->count(),
        ]);
    }

    public function reply(Request $request, Testimonial $testimonial)
    {
        $this->authorize('reply', $testimonial);

        $user = Auth::user();

        $request->validate([
            'reply' => 'required|string|max:1000',
        ]);

        $testimonial->update([
            'reply' => $request->reply,
            'replied_at' => Carbon::now(),
            'replied_by' => auth()->id(),
        ]);

        Activity::create([
            'business_id' => $testimonial->business_id,
            'type' => 'testimonial',
            'title' => 'Replied to Testimonial',
            'description' => "{$user->name} replied to {$testimonial->name}'s testimonial.",
        ]);

        // Imported Google reviews have no account to notify.
        if ($testimonial->user_id) {
            NotificationHelper::send(
                $testimonial->user_id,
                'Response from business owner',
                'The store replied to your review. Click to read it.',
                route('business.show', $testimonial->business->slug).'#reviews'
            );
        }

        return back()->with('success', 'Reply posted.');
    }

    public function like(Testimonial $testimonial)
    {
        $user = auth()->user();

        $alreadyLiked = $testimonial->likes()->where('user_id', $user->id)->exists();

        if ($alreadyLiked) {
            return back()->with('error', 'You have already liked it.');
        }

        $testimonial->likes()->create([
            'user_id' => $user->id,
        ]);

        Activity::create([
            'business_id' => $testimonial->business_id,
            'type' => 'testimonial',
            'title' => 'Testimonial Liked',
            'description' => "{$user->name} liked testimonial from {$testimonial->name}.",
        ]);

        // Notifikasi ke pemilik testimonial
        if ($testimonial->user_id !== $user->id) {
            NotificationHelper::send(
                $testimonial->user_id,
                'Your comment is liked',
                $user->name.' likes your comment/testimonial.',
                url('/business/'.$testimonial->business->slug) // atau link detail testimoni
            );
        }

        return back()->with('success', 'Thank you for your feedback!');
    }

    // TestimonialController.php (dashboard namespace atau pindah ke general namespace jika untuk frontend user)

    public function update(Request $request, Testimonial $testimonial)
    {
        $this->authorize('update', $testimonial); // Opsional pakai policy

        $request->validate([
            'description' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
        ]);

        $testimonial->update([
            'description' => $request->description,
            'rating' => $request->rating,
        ]);

        Activity::create([
            'business_id' => $testimonial->business_id,
            'type' => 'testimonial',
            'title' => 'Testimonial Updated',
            'description' => "{$testimonial->name} updated their testimonial (rating: {$request->rating}).",
        ]);

        return back()->with('success', 'Testimonial successfully updated.');
    }

    public function destroy(Testimonial $testimonial)
    {
        $this->authorize('delete', $testimonial); // Opsional pakai policy
        $testimonial->delete();

        Activity::create([
            'business_id' => $testimonial->business_id,
            'type' => 'testimonial',
            'title' => 'Testimonial Deleted',
            'description' => "{$testimonial->name}'s testimonial was removed.",
        ]);

        return back()->with('success', 'Testimonial successfully deleted.');
    }
}
