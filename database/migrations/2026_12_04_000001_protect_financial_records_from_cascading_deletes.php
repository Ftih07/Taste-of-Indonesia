<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting a type, QR link, business, product or user used to cascade
 * into orders, order items and payouts. Businesses and products are now
 * soft-deleted; these constraints stop a hard delete from wiping
 * financial history, and order items keep the product name they were
 * sold under.
 */
return new class extends Migration
{
    /** @var array<int, array{0: string, 1: string, 2: string, 3: string}> table, column, references, new rule */
    private const CHANGES = [
        ['businesses', 'type_id', 'types', 'restrict'],
        ['businesses', 'qr_link_id', 'qr_links', 'set null'],
        ['orders', 'business_id', 'businesses', 'restrict'],
        ['orders', 'user_id', 'users', 'restrict'],
        ['order_items', 'product_id', 'products', 'restrict'],
        ['payouts', 'business_id', 'businesses', 'restrict'],
    ];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('product_id');
        });

        DB::statement('UPDATE order_items oi JOIN products p ON p.id = oi.product_id SET oi.product_name = p.name');

        foreach (self::CHANGES as [$table, $column, $references, $rule]) {
            $this->replaceForeignKey($table, $column, $references, $rule);
        }
    }

    public function down(): void
    {
        foreach (self::CHANGES as [$table, $column, $references]) {
            $this->replaceForeignKey($table, $column, $references, 'cascade');
        }

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('product_name');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }

    private function replaceForeignKey(string $table, string $column, string $references, string $rule): void
    {
        Schema::table($table, function (Blueprint $blueprint) use ($column, $references, $rule) {
            $blueprint->dropForeign([$column]);
            $blueprint->foreign($column)->references('id')->on($references)->onDelete($rule);
        });
    }
};
