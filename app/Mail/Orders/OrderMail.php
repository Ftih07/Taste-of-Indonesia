<?php

namespace App\Mail\Orders;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Base for order emails: queued (the queue container sends them) and only
 * after the database transaction that changed the order has committed.
 */
abstract class OrderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->afterCommit();
    }

    /**
     * Order date/time in the marketplace timezone, e.g. "Fri 5 Dec, 21:30".
     */
    protected static function localTime(?\DateTimeInterface $time): ?string
    {
        return $time ? Carbon::instance($time)->timezone(config('marketplace.timezone'))->format('D j M, H:i') : null;
    }
}
