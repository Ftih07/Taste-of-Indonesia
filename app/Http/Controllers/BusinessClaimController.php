<?php

namespace App\Http\Controllers;

use App\Helpers\NotificationHelper;
use App\Models\Business;
use App\Models\BusinessClaim;
use Illuminate\Http\Request;

class BusinessClaimController extends Controller
{
    /**
     * "Start selling": claim a listing that has no owner yet.
     */
    public function create()
    {
        $user = auth()->user();

        if ($user->business?->is_verified) {
            return redirect()->route('dashboard');
        }

        return view('business.claim', [
            'businesses' => Business::whereNull('user_id')
                ->where('managed_by_admin', false)
                ->published()
                ->with('type:id,title')
                ->orderBy('name')
                ->get(['id', 'name', 'address', 'city', 'logo', 'type_id']),
            'pendingBusiness' => $user->business,
            'pendingClaim' => $user->businessClaim?->status === 'pending' ? $user->businessClaim->load('business:id,name') : null,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->business || $user->businessClaim?->status === 'pending') {
            return redirect()->route('business.claim')->with('error', 'You already have a business or a request under review.');
        }

        $request->validate(['business_id' => 'required|integer|exists:businesses,id']);
        $business = Business::findOrFail($request->integer('business_id'));

        if ($business->user_id !== null || $business->managed_by_admin || ! $business->is_published) {
            return back()->with('error', 'This business already has an owner.');
        }

        // A previously rejected claim for the same listing goes back to review.
        BusinessClaim::updateOrCreate(
            ['user_id' => $user->id, 'business_id' => $business->id],
            ['status' => 'pending'],
        );

        NotificationHelper::send(
            $user->id,
            'Your business claim is being processed',
            "We're reviewing your claim for {$business->name}. We will let you know once it is approved.",
            route('business.claim')
        );

        return redirect()->route('business.claim')->with('success', 'Your claim has been sent for review.');
    }
}
