<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Rebuilds a demo site's database from DemoSeeder (scheduled nightly when
 * APP_DEMO=true). Refuses to touch a database that holds anything other
 * than demo data, so it can't wipe a real marketplace by mistake.
 */
class ResetDemo extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Wipe the demo database and seed it again with DemoSeeder (APP_DEMO only)';

    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('demo:reset only runs on demo sites (APP_DEMO=true).');

            return self::FAILURE;
        }

        if (! $this->holdsOnlyDemoData()) {
            $this->error('This database has data that DemoSeeder did not create (no demo admin). Refusing to wipe it.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--force' => true, '--seed' => true, '--seeder' => 'Database\\Seeders\\DemoSeeder']);
        $this->call('optimize:clear');

        return self::SUCCESS;
    }

    /**
     * An empty database, or one DemoSeeder created (its admin account exists).
     */
    private function holdsOnlyDemoData(): bool
    {
        try {
            if (! Schema::hasTable('users') || DB::table('users')->count() === 0) {
                return true;
            }

            // Anyone can register admin@demo.test on a real site; only DemoSeeder makes it an admin.
            return User::where('email', 'admin@demo.test')->first()?->isAdmin() ?? false;
        } catch (Throwable) {
            return false;
        }
    }
}
