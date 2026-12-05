<?php

namespace App\Http\Controllers;

use App\Support\SellerBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Seller dashboard: balance owed by the marketplace, payout history and
 * the bank account payouts go to.
 */
class PayoutDashboardController extends Controller
{
    public function index(): View
    {
        $business = Auth::user()->business;

        return view('dashboard.payouts', [
            'business' => $business,
            'balance' => SellerBalance::for($business),
            'payouts' => $business->payouts()->latest('payout_date')->latest('id')->paginate(15),
        ]);
    }

    public function updateDetails(Request $request): RedirectResponse
    {
        $request->merge([
            'payout_bsb' => preg_replace('/[\s-]/', '', (string) $request->input('payout_bsb')),
            'payout_account_number' => preg_replace('/[\s-]/', '', (string) $request->input('payout_account_number')),
        ]);

        $data = $request->validate([
            'payout_account_name' => ['required', 'string', 'max:100'],
            'payout_bsb' => ['required', 'digits:6'],
            'payout_account_number' => ['required', 'digits_between:5,9'],
        ], [
            'payout_bsb.digits' => 'A BSB has 6 digits, e.g. 062-000.',
            'payout_account_number.digits_between' => 'An Australian account number has 5 to 9 digits.',
        ]);

        // Not mass assignable on purpose: only this form sets bank details.
        Auth::user()->business->forceFill($data)->save();

        return back()->with('success', 'Bank details saved. Payouts go to this account from now on.');
    }
}
