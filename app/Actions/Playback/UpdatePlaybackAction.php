<?php

namespace App\Actions\Playback;

use App\Enums\PlaybackActionType;
use App\Events\PlaybackUpdated;
use App\Exceptions\InvalidPlaybackActionException;
use App\Models\Participant;
use App\Models\PlaybackState;
use App\Repositories\Contracts\PlaybackRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\PlaybackService;
use App\Services\RoomService;
use Illuminate\Support\Facades\DB;

class UpdatePlaybackAction
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly PlaybackRepositoryInterface $playbacks,
        private readonly RoomService $roomService,
        private readonly PlaybackService $playbackService,
    ) {}

    public function execute(
        string $roomSlug,
        Participant $actor,
        PlaybackActionType $action,
        ?float $positionSeconds = null,
    ): PlaybackState {
        return DB::transaction(function () use ($roomSlug, $actor, $action, $positionSeconds): PlaybackState {
            $room = $this->rooms->findForUpdateBySlug($roomSlug);
            $this->roomService->assertNotEnded($room);

            $state = $this->playbacks->findForUpdateByRoomId($room->id);
            if ($state === null) {
                throw new InvalidPlaybackActionException('Playback state is not initialized for this room.');
            }

            $updatedState = $this->playbackService->applyAction(
                room: $room,
                state: $state,
                actor: $actor,
                action: $action,
                positionSeconds: $positionSeconds,
            );

            if ($action === PlaybackActionType::Play) {
                $this->roomService->markActiveIfWaiting($room);
            }

            broadcast(new PlaybackUpdated($room->slug, $updatedState, $action));

            return $updatedState;
        });
    }
}
