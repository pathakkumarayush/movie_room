<?php

namespace App\Services;

use App\Exceptions\ChatDisabledException;
use App\Exceptions\ParticipantMutedException;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Models\Participant;
use App\Models\Room;

class ChatService
{
    public function __construct(
        private readonly RoomService $roomService,
    ) {}

    public function assertCanRead(Room $room, ?Participant $participant): void
    {
        $this->roomService->assertNotEnded($room);

        if ($participant === null || ! $participant->isApproved()) {
            throw new UnauthorizedRoomActionException('Only approved participants can view room chat.');
        }
    }

    public function assertCanSend(Room $room, ?Participant $participant): void
    {
        $this->assertCanRead($room, $participant);

        if (! $room->chat_enabled) {
            throw new ChatDisabledException;
        }

        if ($participant->is_muted) {
            throw new ParticipantMutedException;
        }
    }

    public function sanitizeBody(string $body): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $body);

        return trim((string) $cleaned);
    }
}
