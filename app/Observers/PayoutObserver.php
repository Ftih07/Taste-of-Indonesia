<?php

namespace App\Observers;

use App\Enums\PayoutStatus;
use App\Helpers\NotificationHelper;
use App\Mail\PayoutSent;
use App\Models\Activity;
use App\Models\Payout;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the store when a payout is marked as sent (created as sent, or
 * moved from scheduled to sent), whichever admin screen did it.
 */
class PayoutObserver
{
    public function saved(Payout $payout): void
    {
        if ($payout->status !== PayoutStatus::Paid || ! ($payout->wasRecentlyCreated || $payout->wasChanged('status'))) {
            return;
        }

        $business = $payout->business;
        $amount = 'A$'.number_format((float) $payout->amount, 2);

        Activity::create([
            'business_id' => $payout->business_id,
            'type' => 'payout',
            'title' => 'Payout sent',
            'description' => "{$amount} was transferred to your bank account".($payout->reference ? " (reference {$payout->reference})." : '.'),
        ]);

        if ($business?->user_id) {
            NotificationHelper::send($business->user_id, 'Payout sent', "{$amount} is on its way to your bank account.", route('dashboard.payouts'));
        }

        if ($business?->user) {
            Mail::to($business->user)->queue(new PayoutSent($payout));
        }
    }
}
