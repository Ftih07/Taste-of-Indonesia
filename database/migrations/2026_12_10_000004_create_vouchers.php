<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discount vouchers. An admin creates them for chosen stores; the discount
 * comes off the items subtotal and the store bears it (it lowers
 * orders.total_price, and with it the store's payout). The customer types
 * the code at checkout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();          // stored upper-case
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('discount_type', ['percent', 'fixed']);
            $table->decimal('discount_value', 10, 2);       // percent (1–100) or AUD
            $table->decimal('max_discount', 10, 2)->nullable();   // cap for percentage vouchers
            $table->decimal('min_subtotal', 10, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();   // all customers together; null = unlimited
            $table->unsignedInteger('per_customer_limit')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('business_voucher', function (Blueprint $table) {
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->primary(['voucher_id', 'business_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('subtotal')->constrained()->nullOnDelete();
            $table->string('voucher_code', 50)->nullable()->after('voucher_id');   // snapshot, kept if the voucher is deleted
            $table->decimal('discount', 10, 2)->default(0)->after('voucher_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn(['voucher_code', 'discount']);
        });

        Schema::dropIfExists('business_voucher');
        Schema::dropIfExists('vouchers');
    }
};
