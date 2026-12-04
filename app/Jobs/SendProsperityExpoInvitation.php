<?php

namespace App\Jobs;

use App\Mail\ProsperityExpoMail;
use App\Models\ProsperityExpoSentEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * One Prosperity Expo invitation. Queued so a bulk send of hundreds of
 * recipients does not run (and time out) inside an admin request, and a
 * single failure is retried without stopping the others.
 */
class SendProsperityExpoInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> seconds between attempts */
    public array $backoff = [60, 300];

    public function __construct(public ProsperityExpoSentEmail $invitation) {}

    public function handle(): void
    {
        Mail::to($this->invitation->email)->send(new ProsperityExpoMail($this->invitation));

        $this->invitation->update(['sent_at' => now()]);
    }
}
