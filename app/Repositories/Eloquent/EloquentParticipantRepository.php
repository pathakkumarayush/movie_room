<?php

namespace App\Repositories\Eloquent;

use App\Enums\ParticipantRole;
use App\Models\Participant;
use App\Repositories\Contracts\ParticipantRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentParticipantRepository implements ParticipantRepositoryInterface
{
    public function create(array $attributes): Participant
    {
        return Participant::create($attributes);
    }

    public function findByIdInRoom(int $participantId, int $roomId): ?Participant
    {
        return Participant::query()
            ->where('room_id', $roomId)
            ->where('id', $participantId)
            ->first();
    }

    public function findByTokenHash(int $roomId, string $tokenHash): ?Participant
    {
        return Participant::query()
            ->where('room_id', $roomId)
            ->where('session_token_hash', $tokenHash)
            ->first();
    }

    public function findHostByRoomId(int $roomId): ?Participant
    {
        return Participant::query()
            ->where('room_id', $roomId)
            ->where('role', ParticipantRole::Host->value)
            ->first();
    }

    public function findByRoomAndUser(int $roomId, int $userId): ?Participant
    {
        return Participant::query()
            ->where('room_id', $roomId)
            ->where('user_id', $userId)
            ->first();
    }

    public function listByRoom(int $roomId, array $statuses = []): Collection
    {
        return Participant::query()
            ->where('room_id', $roomId)
            ->when($statuses !== [], fn ($q) => $q->whereIn('status', $statuses))
            ->orderByRaw("CASE WHEN role = 'host' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
    }

    public function update(Participant $participant, array $attributes): Participant
    {
        $participant->fill($attributes);
        $participant->save();

        return $participant->refresh();
    }
}
