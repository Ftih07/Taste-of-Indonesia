<?php

namespace Tests\Feature;

use App\Models\TrafficLog;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionOpsTest extends TestCase
{
    private function scheduled(string $command): Event
    {
        return collect(app(Schedule::class)->events())->first(fn (Event $event) => str_contains((string) $event->command, $command));
    }

    public function test_the_scheduler_drains_the_queue_only_where_no_worker_runs(): void
    {
        $worker = $this->scheduled('queue:work');

        config(['queue.worker_via_scheduler' => false]);
        $this->assertFalse($worker->filtersPass($this->app));

        config(['queue.worker_via_scheduler' => true]);
        $this->assertTrue($worker->filtersPass($this->app));
        $this->assertSame('* * * * *', $worker->expression);
        $this->assertStringContainsString('--stop-when-empty', (string) $worker->command);
    }

    public function test_overlap_locks_expire_quickly_after_a_killed_run(): void
    {
        foreach (['orders:expire-unpaid', 'orders:expire-unaccepted', 'queue:work'] as $command) {
            $event = $this->scheduled($command);

            $this->assertTrue($event->withoutOverlapping, $command);
            $this->assertLessThanOrEqual(30, $event->expiresAt, $command);
        }
    }

    public function test_housekeeping_is_scheduled(): void
    {
        foreach (['model:prune', 'auth:clear-resets', 'queue:prune-failed'] as $command) {
            $this->assertSame('0 0 * * *', $this->scheduled($command)->expression, $command);
        }
    }

    public function test_page_views_older_than_a_year_are_pruned(): void
    {
        $old = TrafficLog::create(['ip_address' => '1.1.1.1', 'url' => '/', 'user_agent' => 'x']);
        $old->forceFill(['created_at' => now()->subYear()->subDay()])->save();
        $recent = TrafficLog::create(['ip_address' => '1.1.1.1', 'url' => '/', 'user_agent' => 'x']);

        $this->artisan('model:prune', ['--model' => [TrafficLog::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    public function test_make_admin_creates_the_first_admin(): void
    {
        $this->artisan('users:make-admin', ['email' => 'Owner@Example.test', '--name' => 'Owner'])
            ->expectsQuestion('Password for the new account (min. 8 characters, letters and numbers)', 'short')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'owner@example.test']);

        $this->artisan('users:make-admin', ['email' => 'Owner@Example.test', '--name' => 'Owner'])
            ->expectsQuestion('Password for the new account (min. 8 characters, letters and numbers)', 'Rendang2026')
            ->assertSuccessful();

        $owner = User::where('email', 'owner@example.test')->sole();
        $this->assertTrue($owner->isAdmin());
        $this->assertTrue(Hash::check('Rendang2026', $owner->password));
    }

    public function test_make_admin_promotes_an_existing_user(): void
    {
        $user = $this->customer();

        $this->artisan('users:make-admin', ['email' => $user->email])->assertSuccessful();

        $this->assertTrue($user->fresh()->isAdmin());
    }
}
