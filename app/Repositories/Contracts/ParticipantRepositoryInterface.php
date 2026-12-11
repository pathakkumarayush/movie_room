<?php

namespace App\Repositories\Contracts;

use App\Models\Participant;
use Illuminate\Support\Collection;

interface ParticipantRepositoryInterface
{
    public function create(array $attributes): Participant;

    public function findByIdInRoom(int $participantId, int $roomId): ?Participant;

    public function findByTokenHash(int $roomId, string $tokenHash): ?Participant;

    public function findHostByRoomId(int $roomId): ?Participant;

    public function findByRoomAndUser(int $roomId, int $userId): ?Participant;

    /**
     * @param  array<int, string>  $statuses
     */
    public function listByRoom(int $roomId, array $statuses = []): Collection;

    public function update(Participant $participant, array $attributes): Participant;
}
