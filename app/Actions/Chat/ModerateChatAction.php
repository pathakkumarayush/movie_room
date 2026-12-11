<?php

namespace App\Actions\Chat;

use App\Enums\ParticipantRole;
use App\Events\ChatStatusUpdated;
use App\Events\MessageDeleted;
use App\Events\ParticipantMuted;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Models\Participant;
use App\Models\Room;
use App\Repositories\Contracts\ChatRepositoryInterface;
use App\Repositories\Contracts\ParticipantRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\RoomService;
use Illuminate\Support\Facades\DB;

class ModerateChatAction
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly ParticipantRepositoryInterface $participants,
        private readonly ChatRepositoryInterface $chats,
        private readonly RoomService $roomService,
    ) {}

    public function deleteMessage(Room $room, Participant $actor, int $messageId): int
    {
        return DB::transaction(function () use ($room, $actor, $messageId): int {
            $this->roomService->assertNotEnded($room);

            $message = $this->chats->findByIdInRoom($messageId, $room->id);
            if ($message === null) {
                abort(404, 'Message not found.');
            }

            $this->chats->softDelete($message, $actor->id);

            broadcast(new MessageDeleted(
                roomSlug: $room->slug,
                messageId: $message->id,
                deletedByParticipantId: $actor->id,
                deletedAtIso: now()->toIso8601String(),
            ));

            return $message->id;
        });
    }

    public function setMute(Room $room, Participant $target, bool $muted): Participant
    {
        return DB::transaction(function () use ($room, $target, $muted): Participant {
            $this->roomService->assertNotEnded($room);

            if ($target->role === ParticipantRole::Host) {
                throw new UnauthorizedRoomActionException('Cannot mute the room host.');
            }

            $updated = $this->participants->update($target, [
                'is_muted' => $muted,
                'muted_at' => $muted ? now() : null,
            ]);

            broadcast(new ParticipantMuted($room->slug, $updated));

            return $updated;
        });
    }

    public function setChatEnabled(Room $room, bool $enabled): Room
    {
        return DB::transaction(function () use ($room, $enabled): Room {
            $this->roomService->assertNotEnded($room);

            $updated = $this->rooms->update($room, [
                'chat_enabled' => $enabled,
            ]);

            broadcast(new ChatStatusUpdated($updated->slug, $updated->chat_enabled));

            return $updated;
        });
    }
}
