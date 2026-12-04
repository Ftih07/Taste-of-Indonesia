<?php

// app/Models/Message.php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'chat_id',
        'sender_id',
        'message',
        'image_path',
        'type',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // app/Models/Message.php
    protected static function booted()
    {
        static::created(function (Message $message) {
            // update updated_at chat agar sidebar ke-urut paling baru
            Chat::whereKey($message->chat_id)->update(['updated_at' => now()]);
        });
    }

    /**
     * Messages the given user has not read yet (sent by the other party).
     * read_at is the source of truth; is_read is kept in sync for old views.
     */
    public function scopeUnreadBy(Builder $query, int $userId): void
    {
        $query->where('sender_id', '!=', $userId)->whereNull('read_at');
    }
}
