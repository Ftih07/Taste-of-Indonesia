<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores run by the platform's admins (typically a delivery partner's own
 * store) rather than by an owner account: they sell without an owner, admins
 * get their new orders and accept them in the admin panel, and nobody can
 * claim them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->boolean('managed_by_admin')->default(false)->after('partner_id');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn('managed_by_admin');
        });
    }
};
