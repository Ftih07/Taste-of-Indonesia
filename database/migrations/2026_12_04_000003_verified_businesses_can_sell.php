<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Selling no longer needs a second admin approval: every verified business
 * that was waiting for "order activation" is activated.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('businesses')
            ->where('is_verified', true)
            ->whereIn('orders_status', ['not_requested', 'pending'])
            ->update(['orders_status' => 'approved']);
    }

    public function down(): void
    {
        // Not reversible: the previous per-business request state is not kept.
    }
};
