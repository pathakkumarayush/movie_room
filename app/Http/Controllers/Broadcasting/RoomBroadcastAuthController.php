<?php

namespace App\Http\Controllers\Broadcasting;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\ParticipantService;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

class RoomBroadcastAuthController extends Controller
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly ParticipantService $participantService,
    ) {}

    public function authenticate(Request $request): mixed
    {
        $channelName = (string) $request->input('channel_name', '');

        if ($request->user() === null) {
            $participant = $this->resolveGuestParticipantForChannel($channelName, $request);

            if ($participant === null) {
                abort(403, 'Unauthorized channel subscription.');
            }

            $request->attributes->set('broadcast_participant', $participant);
            $request->setUserResolver(fn () => new GenericUser([
                'id' => 'participant_'.$participant->id,
                'participant_id' => $participant->id,
                'room_id' => $participant->room_id,
            ]));
        }

        return Broadcast::auth($request);
    }

    private function resolveGuestParticipantForChannel(string $channelName, Request $request): ?Participant
    {
        if (preg_match('/^presence-room\.([A-Za-z0-9]+)$/', $channelName, $matches) === 1) {
            $room = $this->rooms->findBySlug($matches[1]);
            if ($room === null) {
                return null;
            }

            return $this->participantService->resolveCurrentParticipant($room, $request);
        }

        if (preg_match('/^private-participant\.(\d+)$/', $channelName, $matches) === 1) {
            $participant = Participant::with('room')->find((int) $matches[1]);
            if ($participant === null || $participant->room === null) {
                return null;
            }

            $rawToken = $request->cookie($this->participantService->cookieName($participant->room->slug));
            if (! is_string($rawToken) || $rawToken === '') {
                return null;
            }

            return hash_equals($participant->session_token_hash, hash('sha256', $rawToken))
                ? $participant
                : null;
        }

        return null;
    }
}
