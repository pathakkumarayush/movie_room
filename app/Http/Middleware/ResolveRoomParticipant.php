<?php

namespace App\Http\Middleware;

use App\Exceptions\UnauthorizedRoomActionException;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\ParticipantService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveRoomParticipant
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly ParticipantService $participantService,
    ) {}

    public function handle(Request $request, Closure $next, ?string $requirement = null): Response
    {
        $slug = (string) $request->route('slug');
        $room = $this->rooms->findBySlugOrFail($slug);
        $participant = $this->participantService->resolveCurrentParticipant($room, $request);

        if ($requirement === 'approved') {
            $isHost = $request->user() !== null && (int) $room->host_user_id === (int) $request->user()->id;

            if (! $isHost && ($participant === null || ! $participant->isApproved())) {
                throw new UnauthorizedRoomActionException('You must be an approved participant to access this room.');
            }
        } elseif ($participant === null) {
            throw new UnauthorizedRoomActionException('Participant session not found for this room.');
        }

        $request->attributes->set('room', $room);
        $request->attributes->set('participant', $participant);

        return $next($request);
    }
}
