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

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return BelongsTo<User, $this> */
    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    /** @return BelongsTo<User, $this> */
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

    public function hasParticipant(int $userId): bool
    {
        return in_array($userId, [(int) $this->user_one_id, (int) $this->user_two_id], true);
    }

    /**
     * The other participant (load userOne/userTwo first to avoid extra queries).
     */
    public function counterpart(int $userId): ?User
    {
        return (int) $this->user_one_id === $userId ? $this->userTwo : $this->userOne;
    }

    /**
     * How the conversation is titled for $userId: the store's name when talking
     * to its owner, "Taste of Indonesia Support" for the support account,
     * otherwise the other person's name.
     *
     * @return array{title: string, subtitle: ?string}
     */
    public function labelFor(int $userId): array
    {
        $other = $this->counterpart($userId);
        $business = $this->business;

        if ($other && $other->id === User::supportAgent()?->id) {
            return ['title' => 'Taste of Indonesia Support', 'subtitle' => $business?->name];
        }

        if ($other && $business && (int) $business->user_id === $other->id) {
            return ['title' => $business->name, 'subtitle' => $other->name];
        }

        return ['title' => $other->name ?? 'Unknown user', 'subtitle' => $business?->name];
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
