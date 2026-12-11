<?php

namespace App\Repositories\Eloquent;

use App\Models\ChatMessage;
use App\Repositories\Contracts\ChatRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentChatRepository implements ChatRepositoryInterface
{
    public function create(array $attributes): ChatMessage
    {
        $message = ChatMessage::create($attributes);
        $message->load('participant');

        return $message;
    }

    public function findByIdInRoom(int $messageId, int $roomId): ?ChatMessage
    {
        return ChatMessage::query()
            ->where('room_id', $roomId)
            ->where('id', $messageId)
            ->first();
    }

    public function listRecentByRoom(int $roomId, int $limit = 50, ?int $beforeId = null): Collection
    {
        return ChatMessage::query()
            ->with('participant')
            ->where('room_id', $roomId)
            ->when($beforeId !== null, fn ($q) => $q->where('id', '<', $beforeId))
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    public function softDelete(ChatMessage $message, int $deletedByParticipantId): ChatMessage
    {
        $message->deleted_by_participant_id = $deletedByParticipantId;
        $message->save();
        $message->delete();

        return $message;
    }

    public function softDeleteAllByRoom(int $roomId): int
    {
        return ChatMessage::query()
            ->where('room_id', $roomId)
            ->delete();
    }
}
