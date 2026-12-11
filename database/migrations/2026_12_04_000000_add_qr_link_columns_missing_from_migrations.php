<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production has businesses.qr_link_id and qr_links.business_id (added by
 * hand, never migrated), so fresh installs were missing them. Create them
 * only when absent; on the production schema this is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('businesses', 'qr_link_id')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->foreignId('qr_link_id')->nullable()->after('type_id')
                    ->constrained('qr_links')->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('qr_links', 'business_id')) {
            Schema::table('qr_links', function (Blueprint $table) {
                $table->foreignId('business_id')->nullable()
                    ->constrained('businesses')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty: on production these columns predate this migration.
    }
};
