<?php

namespace App\Services\Checkout;

use App\Models\Voucher;

final readonly class AppliedVoucher
{
    public function __construct(
        public Voucher $voucher,
        public int $discountCents,
    ) {}
}
