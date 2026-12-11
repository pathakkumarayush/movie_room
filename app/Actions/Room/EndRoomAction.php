<?php

namespace App\Actions\Room;

use App\Enums\PlaybackStatus;
use App\Enums\RoomStatus;
use App\Events\RoomEnded;
use App\Models\Participant;
use App\Models\Room;
use App\Repositories\Contracts\ChatRepositoryInterface;
use App\Repositories\Contracts\PlaybackRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\RoomService;
use Illuminate\Support\Facades\DB;

class EndRoomAction
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly PlaybackRepositoryInterface $playbacks,
        private readonly ChatRepositoryInterface $chats,
        private readonly RoomService $roomService,
    ) {}

    public function execute(string $roomSlug, Participant $actor): Room
    {
        return DB::transaction(function () use ($roomSlug, $actor): Room {
            $room = $this->rooms->findForUpdateBySlug($roomSlug);
            $this->roomService->assertNotEnded($room);

            $now = now();

            $endedRoom = $this->rooms->update($room, [
                'status' => RoomStatus::Ended,
                'chat_enabled' => false,
                'ended_at' => $now,
            ]);

            $playback = $this->playbacks->findForUpdateByRoomId($room->id);
            if ($playback !== null) {
                $this->playbacks->update($playback, [
                    'status' => PlaybackStatus::Stopped,
                    'current_time_seconds' => 0.0,
                    'last_event_at' => $now,
                    'updated_by_participant_id' => $actor->id,
                    'version' => $playback->version + 1,
                ]);
            }

            // Archive chat history by soft-deleting active room messages upon session end.
            $this->chats->softDeleteAllByRoom($room->id);

            broadcast(new RoomEnded(
                roomSlug: $endedRoom->slug,
                endedAtIso: $now->toIso8601String(),
            ));

            return $endedRoom;
        });
    }
}
