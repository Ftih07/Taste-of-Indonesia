<?php

namespace App\Console\Commands;

use App\Actions\Orders\StoreInvoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * One-off for existing installs: invoices used to be written to the public
 * disk (reachable by anyone with the URL). Move them to the private disk.
 */
class MakeInvoicesPrivate extends Command
{
    protected $signature = 'invoices:make-private';

    protected $description = 'Move PDF invoices from public storage to the private disk';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(StoreInvoice::DISK);
        $moved = 0;

        foreach ($public->files('invoices') as $path) {
            if (! str_ends_with($path, '.pdf')) {
                continue;
            }

            if (! $private->exists($path)) {
                $private->put($path, (string) $public->get($path));
            }

            $public->delete($path);
            $moved++;
        }

        $this->info("Moved {$moved} invoice(s) to private storage.");

        return self::SUCCESS;
    }
}
