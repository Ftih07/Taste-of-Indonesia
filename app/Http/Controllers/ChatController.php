<?php

// app/Http/Controllers/ChatController.php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Services\ChatService;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function customerIndex(Request $request)
    {
        return $this->renderChatPage($request);
    }

    public function sellerIndex(Request $request)
    {
        return $this->renderChatPage($request, 'seller');
    }

    public function partnerIndex(Request $request)
    {
        return $this->renderChatPage($request, 'partner');
    }

    /**
     * @param  'seller'|'partner'|null  $area  Sellers and couriers see the chat inside their dashboard.
     */
    private function renderChatPage(Request $request, ?string $area = null)
    {
        $userId = (int) auth()->id();
        $mine = Chat::where(fn ($q) => $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId));

        // The requested conversation if it is the user's, otherwise the most recent one.
        $selectedChat = ($request->filled('chat_id') ? (clone $mine)->find($request->integer('chat_id')) : null)
            ?? $mine->latest('updated_at')->first();

        return view('chat.index', ['selectedChat' => $selectedChat, 'area' => $area]);
    }

    public function send(Request $request, Chat $chat)
    {
        abort_unless(in_array(auth()->id(), [$chat->user_one_id, $chat->user_two_id]), 403);

        $validated = $request->validate([
            'message' => 'nullable|string|max:2000|required_without:image',
            'image' => 'nullable|image|max:2048',
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('chat_images', 'public')
            : null;

        ChatService::sendMessage(
            $chat->id,
            auth()->id(),
            $validated['message'] ?? null,
            $imagePath ? 'image' : 'text',
            $imagePath
        );

        $chat->touch(); // jaga-jaga kalau booted() ke-skip

        // Kalau dipanggil dari AJAX/Livewire bisa balikin JSON
        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }
}
