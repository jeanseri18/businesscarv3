<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


class ChatController extends Controller
{
    public function conversations(Request $request)
    {
        $userId = $request->integer('user_id');
        if (!$userId) {
            return response()->json(['error' => 'user_id is required'], 400);
        }

        $items = Conversation::query()
            ->whereHas('participants', function (Builder $q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->with([
                'participants.user:id,name,email,role,photo_path,scan_count',
                'lastMessage',
            ])
            ->orderByDesc(
                Message::select('id')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->latest('id')
                    ->take(1)
            )
            ->get();

        $data = $items->map(function (Conversation $c) use ($userId) {
            $peer = $c->participants->firstWhere('user_id', '!=', $userId);
            $me = $c->participants->firstWhere('user_id', $userId);
            $unread = 0;
            if ($me) {
                $lastReadAt = $me->last_read_at;
                $unread = $c->messages()
                    ->when($lastReadAt, function ($q) use ($lastReadAt) {
                        $q->where('created_at', '>', $lastReadAt);
                    })
                    ->where('sender_id', '!=', $userId)
                    ->count();
            }

            return [
                'id' => $c->id,
                'type' => $c->type,
                'peer' => $peer ? [
                    'id' => $peer->user->id,
                    'name' => $peer->user->name,
                    'email' => $peer->user->email,
                    'role' => $peer->user->role,
                    'photo_url' => $peer->user->photo_url,
                ] : null,
                'last_message' => $c->lastMessage ? [
                    'id' => $c->lastMessage->id,
                    'sender_id' => $c->lastMessage->sender_id,
                    'body' => $c->lastMessage->body,
                    'created_at' => $c->lastMessage->created_at?->toIso8601String(),
                ] : null,
                'unread' => $unread,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function upsertConversation(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'peer_user_id' => ['required', 'integer', 'exists:users,id', 'different:user_id'],
        ]);

        $me = User::findOrFail($data['user_id']);
        $peer = User::findOrFail($data['peer_user_id']);

        if (!$this->canChat($me, $peer)) {
            return response()->json(['error' => 'Chat non autorisé pour ces profils.'], 403);
        }

        [$one, $two] = $this->normalizePair($me->id, $peer->id);

        $conversationQuery = Conversation::query();
        if (Schema::hasColumn('conversations', 'type')) {
            $conversationQuery->where('type', 'direct');
        }

        $hasNewPair = Schema::hasColumn('conversations', 'user_one_id') && Schema::hasColumn('conversations', 'user_two_id');
        $hasOldPair = Schema::hasColumn('conversations', 'user1_id') && Schema::hasColumn('conversations', 'user2_id');

        if ($hasNewPair && $hasOldPair) {
            $conversationQuery->where(function ($q) use ($one, $two) {
                $q->where(function ($q2) use ($one, $two) {
                    $q2->where('user_one_id', $one)->where('user_two_id', $two);
                })->orWhere(function ($q2) use ($one, $two) {
                    $q2->where('user1_id', $one)->where('user2_id', $two);
                });
            });
        } elseif ($hasNewPair) {
            $conversationQuery->where('user_one_id', $one)->where('user_two_id', $two);
        } elseif ($hasOldPair) {
            $conversationQuery->where('user1_id', $one)->where('user2_id', $two);
        } else {
            return response()->json(['error' => 'Schéma conversations invalide.'], 500);
        }

        $conversation = $conversationQuery->first();

        if (!$conversation) {
            $conversation = DB::transaction(function () use ($me, $peer, $one, $two) {
                $payload = [
                    'type' => 'direct',
                    'user_one_id' => $one,
                    'user_two_id' => $two,
                    'created_by' => $me->id,
                    'user1_id' => $one,
                    'user2_id' => $two,
                ];

                try {
                    $c = Conversation::create($payload);
                } catch (\Illuminate\Database\QueryException $e) {
                    $msg = $e->getMessage();
                    $fallback = $payload;
                    foreach (['type', 'user_one_id', 'user_two_id', 'created_by', 'user1_id', 'user2_id'] as $key) {
                        if (str_contains($msg, "Unknown column '{$key}'")) {
                            unset($fallback[$key]);
                        }
                    }
                    $c = Conversation::create($fallback);
                }

                ConversationParticipant::create([
                    'conversation_id' => $c->id,
                    'user_id' => $me->id,
                ]);

                ConversationParticipant::create([
                    'conversation_id' => $c->id,
                    'user_id' => $peer->id,
                ]);

                return $c;
            });
        }

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'type' => $conversation->type,
            ],
        ]);
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $userId = $request->integer('user_id');
        if (!$userId) {
            return response()->json(['error' => 'user_id is required'], 400);
        }

        if (!$this->isParticipant($conversation->id, $userId)) {
            return response()->json(['error' => 'Accès refusé'], 403);
        }

        $sinceId = $request->integer('since_id');
        $limit = max(1, min(100, $request->integer('limit', 50)));

        $query = Message::where('conversation_id', $conversation->id)
            ->orderBy('id', 'desc');

        if ($sinceId) {
            $query->where('id', '>', $sinceId)->orderBy('id', 'asc');
        }

        $messages = $query->limit($limit)->get();

        if (!$sinceId) {
            $messages = $messages->reverse()->values();
        }

        return response()->json([
            'data' => $messages->map(function (Message $m) {
                return [
                    'id' => $m->id,
                    'conversation_id' => $m->conversation_id,
                    'sender_id' => $m->sender_id,
                    'body' => $m->body,
                    'created_at' => $m->created_at?->toIso8601String(),
                ];
            }),
        ]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        if (!$this->isParticipant($conversation->id, $data['user_id'])) {
            return response()->json(['error' => 'Accès refusé'], 403);
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $data['user_id'],
            'body' => $data['body'],
        ]);

        return response()->json([
            'message' => [
                'id' => $message->id,
                'conversation_id' => $message->conversation_id,
                'sender_id' => $message->sender_id,
                'body' => $message->body,
                'created_at' => $message->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function markRead(Request $request, Conversation $conversation)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $data['user_id'])
            ->update(['last_read_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function searchUsers(Request $request)
    {
        $q = $request->string('q')->toString();
        if ($q === '') {
            return response()->json(['data' => []]);
        }

        $userId = $request->integer('user_id');

        $users = User::query()
            ->whereIn('role', ['commercial', 'entreprise'])
            ->when($userId, fn($qq) => $qq->where('id', '!=', $userId))
            ->where(function ($qq) use ($q) {
                $qq->where('name', 'like', '%' . $q . '%')
                    ->orWhere('email', 'like', '%' . $q . '%')
                    ->orWhere('code_commercial', 'like', '%' . $q . '%');
            })
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $users->map(function (User $u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->role,
                    'photo_url' => $u->photo_url,
                ];
            }),
        ]);
    }

    private function normalizePair(int $a, int $b): array
    {
        return $a < $b ? [$a, $b] : [$b, $a];
    }

    private function isParticipant(int $conversationId, int $userId): bool
    {
        return ConversationParticipant::where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->exists();
    }

    private function canChat(User $me, User $peer): bool
    {
        if ($me->role !== 'commercial' && $me->role !== 'entreprise') {
            return false;
        }
        if ($peer->role !== 'commercial' && $peer->role !== 'entreprise') {
            return false;
        }

        if ($me->role === 'entreprise' && $peer->role === 'entreprise') {
            return false;
        }

        return true;
    }
}
