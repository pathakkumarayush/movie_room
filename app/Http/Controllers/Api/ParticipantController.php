<?php

namespace App\Http\Controllers\Api;

use App\Actions\Chat\ModerateChatAction;
use App\Actions\Participant\JoinRoomAction;
use App\Enums\ParticipantStatus;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\JoinRoomRequest;
use App\Http\Resources\ParticipantResource;
use App\Models\Participant;
use App\Models\Room;
use App\Repositories\Contracts\ParticipantRepositoryInterface;
use App\Services\ParticipantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParticipantController extends Controller
{
    public function join(
        JoinRoomRequest $request,
        string $slug,
        JoinRoomAction $action,
        ParticipantService $participantService,
    ): JsonResponse {
        $result = $action->execute($slug, $request->validated('display_name'), $request);
        $participant = $result['participant'];
        $statusCode = $participant->status === ParticipantStatus::Pending ? 202 : 201;

        $response = response()->json([
            'success' => true,
            'data' => new ParticipantResource($participant),
        ], $statusCode);

        if ($result['raw_token'] !== null) {
            $response->withCookie($participantService->makeCookie($slug, $result['raw_token']));
        }

        return $response;
    }

    public function requestAccess(
        JoinRoomRequest $request,
        string $slug,
        JoinRoomAction $action,
        ParticipantService $participantService,
    ): JsonResponse {
        return $this->join($request, $slug, $action, $participantService);
    }

    public function index(Request $request, ParticipantRepositoryInterface $participants): JsonResponse
    {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        /** @var Participant $actor */
        $actor = $request->attributes->get('participant');

        $statuses = $actor->isHost()
            ? [ParticipantStatus::Approved->value, ParticipantStatus::Pending->value]
            : [ParticipantStatus::Approved->value];

        $list = $participants->listByRoom($room->id, $statuses);

        return response()->json([
            'success' => true,
            'data' => ParticipantResource::collection($list),
        ]);
    }

    public function approve(
        Request $request,
        string $slug,
        int $participantId,
        ParticipantRepositoryInterface $participants,
        ParticipantService $participantService,
    ): JsonResponse {
        $target = $this->authorizeTarget($request, $participantId, 'approve', $participants);
        /** @var Room $room */
        $room = $request->attributes->get('room');

        $updated = $participantService->approve($room, $target);

        return response()->json([
            'success' => true,
            'data' => new ParticipantResource($updated),
        ]);
    }

    public function reject(
        Request $request,
        string $slug,
        int $participantId,
        ParticipantRepositoryInterface $participants,
        ParticipantService $participantService,
    ): JsonResponse {
        $target = $this->authorizeTarget($request, $participantId, 'reject', $participants);
        /** @var Room $room */
        $room = $request->attributes->get('room');

        $updated = $participantService->reject($room, $target);

        return response()->json([
            'success' => true,
            'data' => new ParticipantResource($updated),
        ]);
    }

    public function mute(
        Request $request,
        string $slug,
        int $participantId,
        ParticipantRepositoryInterface $participants,
        ModerateChatAction $action,
    ): JsonResponse {
        $target = $this->authorizeTarget($request, $participantId, 'mute', $participants);
        /** @var Room $room */
        $room = $request->attributes->get('room');

        $updated = $action->setMute($room, $target, true);

        return response()->json([
            'success' => true,
            'data' => new ParticipantResource($updated),
        ]);
    }

    public function unmute(
        Request $request,
        string $slug,
        int $participantId,
        ParticipantRepositoryInterface $participants,
        ModerateChatAction $action,
    ): JsonResponse {
        $target = $this->authorizeTarget($request, $participantId, 'mute', $participants);
        /** @var Room $room */
        $room = $request->attributes->get('room');

        $updated = $action->setMute($room, $target, false);

        return response()->json([
            'success' => true,
            'data' => new ParticipantResource($updated),
        ]);
    }

    public function leave(
        Request $request,
        string $slug,
        ParticipantService $participantService,
    ): JsonResponse {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        $participantService->leave($room, $participant);

        return response()->json([
            'success' => true,
            'data' => ['left' => true],
        ])->withCookie($participantService->forgetCookie($slug));
    }

    private function authorizeTarget(
        Request $request,
        int $participantId,
        string $ability,
        ParticipantRepositoryInterface $participants,
    ): Participant {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        $target = $participants->findByIdInRoom($participantId, $room->id);

        if ($target === null) {
            abort(404, 'Participant not found in this room.');
        }

        if ($request->user()?->cannot($ability, [$target, $room]) ?? true) {
            throw new UnauthorizedRoomActionException('Only the room host can manage participants.');
        }

        return $target;
    }
}
