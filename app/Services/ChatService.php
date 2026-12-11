<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;

class ChatService
{
    /**
     * The conversation between two users (in either order) about a business,
     * created when it does not exist yet.
     */
    public static function between(int $userA, int $userB, ?int $businessId = null): Chat
    {
        $chat = Chat::query()
            ->where('business_id', $businessId)
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->where('user_one_id', $userA)->where('user_two_id', $userB))
                ->orWhere(fn ($q) => $q->where('user_one_id', $userB)->where('user_two_id', $userA)))
            ->first();

        return $chat ?? Chat::create(['user_one_id' => $userA, 'user_two_id' => $userB, 'business_id' => $businessId]);
    }

    /**
     * A conversation with the support account (see User::supportAgent()),
     * or null when the site has no admin yet.
     */
    public static function withSupport(int $userId, ?int $businessId = null): ?Chat
    {
        $support = User::supportAgent();

        return $support ? self::between($support->id, $userId, $businessId) : null;
    }

    public static function sendMessage($chatId, $senderId, $message, $type = 'text', $imagePath = null)
    {
        $msg = Message::create([
            'chat_id' => $chatId,
            'sender_id' => $senderId,
            'message' => $message,
            'type' => $type,
            'image_path' => $imagePath,
            'is_read' => false,
        ]);

        // update updated_at supaya chat naik ke atas
        Chat::where('id', $chatId)->update(['updated_at' => now()]);

        return $msg;
    }

    public static function markAsRead($chatId, $userId)
    {
        Message::where('chat_id', $chatId)
            ->unreadBy($userId)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }
}
