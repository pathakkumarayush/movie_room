<?php

namespace App\Repositories\Contracts;

use App\Models\ChatMessage;
use Illuminate\Support\Collection;

interface ChatRepositoryInterface
{
    public function create(array $attributes): ChatMessage;

    public function findByIdInRoom(int $messageId, int $roomId): ?ChatMessage;

    public function listRecentByRoom(int $roomId, int $limit = 50, ?int $beforeId = null): Collection;

    public function softDelete(ChatMessage $message, int $deletedByParticipantId): ChatMessage;

    public function softDeleteAllByRoom(int $roomId): int;
}
