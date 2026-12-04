<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who delivers a delivery order, chosen by the seller when accepting it:
 * the seller themselves, or a platform courier (partner) assigned by an admin.
 * Null for pickup orders and orders accepted before this existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('fulfilled_by', ['seller', 'courier'])->nullable()->after('delivery_option');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('fulfilled_by');
        });
    }
};
