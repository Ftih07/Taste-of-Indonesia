<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One cart per customer per business (the app already assumes it), plus
 * indexes for the queries the dashboards, webhook and widgets run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', fn (Blueprint $table) => $table->unique(['user_id', 'business_id']));
        Schema::table('payments', fn (Blueprint $table) => $table->index('transaction_id'));
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['business_id', 'delivery_status']);
            $table->index('order_date');
        });
        Schema::table('messages', fn (Blueprint $table) => $table->index(['chat_id', 'read_at']));
        Schema::table('traffic_logs', fn (Blueprint $table) => $table->index('created_at'));
        Schema::table('businesses', fn (Blueprint $table) => $table->index('orders_status'));
        Schema::table('news', fn (Blueprint $table) => $table->index('status'));
    }

    public function down(): void
    {
        // MySQL may use these composite indexes to back a foreign key; give the
        // key column its own index before dropping them.
        $this->dropBackingIndex('carts', ['user_id', 'business_id'], 'user_id', unique: true);
        $this->dropBackingIndex('orders', ['business_id', 'delivery_status'], 'business_id');
        $this->dropBackingIndex('messages', ['chat_id', 'read_at'], 'chat_id');

        Schema::table('payments', fn (Blueprint $table) => $table->dropIndex(['transaction_id']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex(['order_date']));
        Schema::table('traffic_logs', fn (Blueprint $table) => $table->dropIndex(['created_at']));
        Schema::table('businesses', fn (Blueprint $table) => $table->dropIndex(['orders_status']));
        Schema::table('news', fn (Blueprint $table) => $table->dropIndex(['status']));
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropBackingIndex(string $table, array $columns, string $foreignKeyColumn, bool $unique = false): void
    {
        if (! Schema::hasIndex($table, [$foreignKeyColumn])) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($foreignKeyColumn));
        }

        Schema::table($table, fn (Blueprint $blueprint) => $unique
            ? $blueprint->dropUnique($columns)
            : $blueprint->dropIndex($columns));
    }
};
