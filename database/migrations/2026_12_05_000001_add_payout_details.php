<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sellers are paid by bank transfer: where to send the money (encrypted
 * with APP_KEY, so keep the key when moving the database) and the bank
 * reference of each payout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->text('payout_account_name')->nullable();
            $table->text('payout_bsb')->nullable();
            $table->text('payout_account_number')->nullable();
        });

        Schema::table('payouts', function (Blueprint $table) {
            $table->string('reference')->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['payout_account_name', 'payout_bsb', 'payout_account_number']);
        });

        Schema::table('payouts', function (Blueprint $table) {
            $table->dropColumn('reference');
        });
    }
};
