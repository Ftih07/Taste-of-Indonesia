<?php

namespace App\Mail;

use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * To the store owner when an admin records a bank transfer as sent.
 */
class PayoutSent extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Payout $payout)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Payout of A$'.number_format((float) $this->payout->amount, 2).' sent');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.payout-sent', with: [
            'payout' => $this->payout,
            'business' => $this->payout->business,
            'url' => route('dashboard.payouts'),
        ]);
    }
}
