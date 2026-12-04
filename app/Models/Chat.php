<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Chat extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'user_one_id',
        'user_two_id',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    // Ambil pesan terakhir (buat sidebar)
    /** @return HasOne<Message, $this> */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    // Unread count untuk user tertentu
    public function unreadCountFor($userId): int
    {
        return $this->messages()->unreadBy($userId)->count();
    }

    public function unreadMessages()
    {
        return $this->messages()->unreadBy((int) auth()->id());
    }

    public function getUnreadCountAttribute(): int
    {
        // Prefer a withCount('messages as unread_count') value when the query loaded one.
        return (int) ($this->attributes['unread_count'] ?? $this->unreadMessages()->count());
    }

    public function getLatestMessageTextAttribute(): ?string
    {
        return $this->latestMessage?->message
            ? Str::limit($this->latestMessage->message, 30) // batasi biar pendek
            : null;
    }
}
