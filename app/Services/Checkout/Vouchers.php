<?php

namespace App\Services\Checkout;

use App\Models\Business;
use App\Models\Order;
use App\Models\Voucher;
use Illuminate\Validation\ValidationException;

/**
 * The single place that decides whether a voucher code applies to a
 * customer's order from a store, and for how much. Checkout (preview and
 * placing the order) and payment confirmation all go through it.
 */
class Vouchers
{
    /**
     * @throws ValidationException (key voucher_code) when the code can't be used
     */
    public function apply(string $code, Business $business, int $userId, int $subtotalCents): AppliedVoucher
    {
        $voucher = Voucher::where('code', strtoupper(trim($code)))->first();

        $fail = fn (string $message) => throw ValidationException::withMessages(['voucher_code' => $message]);

        if (! $voucher || ! $voucher->is_active) {
            $fail("We don't recognise that voucher code.");
        }

        if ($voucher->starts_at?->isFuture()) {
            $fail('This voucher starts on '.$voucher->starts_at->timezone(config('marketplace.timezone'))->format('j M Y').'.');
        }

        if ($voucher->ends_at?->isPast()) {
            $fail('This voucher has expired.');
        }

        if (! $voucher->businesses()->whereKey($business->id)->exists()) {
            $fail("This voucher can't be used at {$business->name}.");
        }

        if ($voucher->min_subtotal !== null && $subtotalCents < (int) round((float) $voucher->min_subtotal * 100)) {
            $fail('This voucher needs a subtotal of at least A$'.number_format((float) $voucher->min_subtotal, 2).'.');
        }

        if ($message = $this->limitReached($voucher, $userId)) {
            $fail($message);
        }

        return new AppliedVoucher($voucher, $voucher->discountCents($subtotalCents));
    }

    /**
     * Re-checked when the payment is confirmed (under a lock on the voucher):
     * two checkouts started at the same time can't both use the last use.
     */
    public function exhaustedFor(Order $order): bool
    {
        $voucher = Voucher::whereKey($order->voucher_id)->lockForUpdate()->first();

        return $voucher !== null && $this->limitReached($voucher, (int) $order->user_id, exceptOrderId: $order->id) !== null;
    }

    private function limitReached(Voucher $voucher, int $userId, ?int $exceptOrderId = null): ?string
    {
        $uses = $voucher->uses()->when($exceptOrderId, fn ($q, $id) => $q->whereKeyNot($id));

        if ($voucher->usage_limit !== null && (clone $uses)->count() >= $voucher->usage_limit) {
            return 'This voucher has been fully used.';
        }

        if ((clone $uses)->where('user_id', $userId)->count() >= $voucher->per_customer_limit) {
            return $voucher->per_customer_limit === 1
                ? "You've already used this voucher."
                : "You've used this voucher the maximum {$voucher->per_customer_limit} times.";
        }

        return null;
    }
}
