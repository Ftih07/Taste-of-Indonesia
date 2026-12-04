<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'business_id'];

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
