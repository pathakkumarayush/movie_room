<?php

namespace App\Http\Controllers\Api;

use App\Actions\Playback\UpdatePlaybackAction;
use App\Enums\PlaybackActionType;
use App\Exceptions\InvalidPlaybackActionException;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Playback\SeekPlaybackRequest;
use App\Http\Resources\PlaybackStateResource;
use App\Models\Participant;
use App\Models\Room;
use App\Repositories\Contracts\PlaybackRepositoryInterface;
use App\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaybackController extends Controller
{
    public function show(
        Request $request,
        PlaybackRepositoryInterface $playbacks,
        RoomService $roomService,
    ): JsonResponse {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        $roomService->assertNotEnded($room);

        $state = $playbacks->findByRoomId($room->id);
        if ($state === null) {
            throw new InvalidPlaybackActionException('Playback state not found.');
        }

        return response()->json([
            'success' => true,
            'data' => new PlaybackStateResource($state),
        ]);
    }

    public function play(Request $request, UpdatePlaybackAction $action): JsonResponse
    {
        return $this->handleHostAction($request, $action, PlaybackActionType::Play);
    }

    public function pause(SeekPlaybackRequest $request, UpdatePlaybackAction $action): JsonResponse
    {
        $position = $request->filled('position_seconds')
            ? (float) $request->validated('position_seconds')
            : null;

        return $this->handleHostAction($request, $action, PlaybackActionType::Pause, $position);
    }

    public function stop(Request $request, UpdatePlaybackAction $action): JsonResponse
    {
        return $this->handleHostAction($request, $action, PlaybackActionType::Stop);
    }

    public function seek(SeekPlaybackRequest $request, UpdatePlaybackAction $action): JsonResponse
    {
        if (! $request->filled('position_seconds')) {
            throw new InvalidPlaybackActionException('Seek position is required.');
        }

        return $this->handleHostAction(
            $request,
            $action,
            PlaybackActionType::Seek,
            (float) $request->validated('position_seconds'),
        );
    }

    private function handleHostAction(
        Request $request,
        UpdatePlaybackAction $action,
        PlaybackActionType $type,
        ?float $positionSeconds = null,
    ): JsonResponse {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        /** @var Participant $actor */
        $actor = $request->attributes->get('participant');

        if ($request->user()?->cannot('controlPlayback', $room) ?? true) {
            throw new UnauthorizedRoomActionException('Only the room host can control video playback.');
        }

        $state = $action->execute($room->slug, $actor, $type, $positionSeconds);

        return response()->json([
            'success' => true,
            'data' => new PlaybackStateResource($state),
        ]);
    }
}
