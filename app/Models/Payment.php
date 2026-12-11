<?php

// app/Models/Payment.php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property PaymentStatus|null $status
 * @property string|null $transaction_id
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = ['payment_method', 'status', 'transaction_id', 'payment_proof_url'];

    protected $casts = [
        'status' => PaymentStatus::class,
    ];

    /** @return HasOne<Order, $this> */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }
}
