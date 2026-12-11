<?php

namespace App\Http\Controllers\Api;

use App\Actions\Room\CreateRoomAction;
use App\Actions\Room\EndRoomAction;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Room\CreateRoomRequest;
use App\Http\Requests\Room\UpdateRoomSettingsRequest;
use App\Http\Resources\RoomResource;
use App\Models\Participant;
use App\Models\Room;
use App\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomApiController extends Controller
{
    public function store(CreateRoomRequest $request, CreateRoomAction $action): JsonResponse
    {
        $room = $action->execute($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'data' => new RoomResource($room),
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        $room->loadMissing('playbackState');

        return response()->json([
            'success' => true,
            'data' => new RoomResource($room),
        ]);
    }

    public function updateSettings(UpdateRoomSettingsRequest $request, RoomService $roomService): JsonResponse
    {
        /** @var Room $room */
        $room = $request->attributes->get('room');

        if ($request->user()?->cannot('update', $room) ?? true) {
            throw new UnauthorizedRoomActionException('Only the room host can update room settings.');
        }

        $updated = $roomService->updateSettings($room, $request->validated());

        return response()->json([
            'success' => true,
            'data' => new RoomResource($updated->load('playbackState')),
        ]);
    }

    public function end(Request $request, EndRoomAction $action): JsonResponse
    {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        if ($request->user()?->cannot('end', $room) ?? true) {
            throw new UnauthorizedRoomActionException('Only the room host can end the session.');
        }

        $endedRoom = $action->execute($room->slug, $participant);

        return response()->json([
            'success' => true,
            'data' => [
                'slug' => $endedRoom->slug,
                'status' => $endedRoom->status->value,
                'ended_at' => $endedRoom->ended_at?->toIso8601String(),
            ],
        ]);
    }
}
