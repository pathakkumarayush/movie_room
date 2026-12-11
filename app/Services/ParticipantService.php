<?php

namespace App\Services;

use App\Enums\ParticipantRole;
use App\Enums\ParticipantStatus;
use App\Events\ParticipantJoined;
use App\Events\ParticipantLeft;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Models\Participant;
use App\Models\Room;
use App\Repositories\Contracts\ParticipantRepositoryInterface;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class ParticipantService
{
    public function __construct(
        private readonly ParticipantRepositoryInterface $participants,
        private readonly RoomService $roomService,
    ) {}

    public function cookieName(string $roomSlug): string
    {
        return 'room_participant_'.$roomSlug;
    }

    /**
     * @return array{raw: string, hash: string}
     */
    public function issueToken(): array
    {
        $raw = bin2hex(random_bytes(32));

        return [
            'raw' => $raw,
            'hash' => hash('sha256', $raw),
        ];
    }

    public function makeCookie(string $roomSlug, string $rawToken): Cookie
    {
        return cookie(
            name: $this->cookieName($roomSlug),
            value: $rawToken,
            minutes: 60 * 24,
            path: '/',
            domain: null,
            secure: false,
            httpOnly: true,
            raw: false,
            sameSite: 'Lax',
        );
    }

    public function forgetCookie(string $roomSlug): Cookie
    {
        return cookie()->forget($this->cookieName($roomSlug), '/');
    }

    public function resolveCurrentParticipant(Room $room, Request $request): ?Participant
    {
        $user = $request->user();

        if ($user !== null && (int) $room->host_user_id === (int) $user->id) {
            $host = $this->participants->findHostByRoomId($room->id);
            if ($host !== null) {
                return $host;
            }
        }

        $rawToken = $request->cookie($this->cookieName($room->slug));
        if (is_string($rawToken) && $rawToken !== '') {
            $participant = $this->participants->findByTokenHash($room->id, hash('sha256', $rawToken));
            if ($participant !== null) {
                return $participant;
            }
        }

        if ($user !== null) {
            return $this->participants->findByRoomAndUser($room->id, $user->id);
        }

        return null;
    }

    public function approve(Room $room, Participant $target): Participant
    {
        $this->roomService->assertNotEnded($room);

        if ($target->role === ParticipantRole::Host) {
            throw new UnauthorizedRoomActionException('Cannot change host approval status.');
        }

        if ($target->status === ParticipantStatus::Left) {
            throw new UnauthorizedRoomActionException('Cannot approve a participant who has already left.');
        }

        if ($target->status === ParticipantStatus::Approved) {
            return $target;
        }

        $updated = $this->participants->update($target, [
            'status' => ParticipantStatus::Approved,
            'joined_at' => $target->joined_at ?? now(),
            'last_seen_at' => now(),
        ]);

        broadcast(new ParticipantJoined($room->slug, $updated));

        return $updated;
    }

    public function reject(Room $room, Participant $target): Participant
    {
        $this->roomService->assertNotEnded($room);

        if ($target->role === ParticipantRole::Host) {
            throw new UnauthorizedRoomActionException('Cannot reject the room host.');
        }

        if ($target->status === ParticipantStatus::Left) {
            throw new UnauthorizedRoomActionException('Cannot reject a participant who has already left.');
        }

        $updated = $this->participants->update($target, [
            'status' => ParticipantStatus::Rejected,
        ]);

        broadcast(new ParticipantJoined($room->slug, $updated));

        return $updated;
    }

    public function leave(Room $room, Participant $participant): Participant
    {
        $this->roomService->assertNotEnded($room);

        if ($participant->status === ParticipantStatus::Left) {
            return $participant;
        }

        $wasApproved = $participant->status === ParticipantStatus::Approved;

        $updated = $this->participants->update($participant, [
            'status' => ParticipantStatus::Left,
            'left_at' => now(),
        ]);

        if ($wasApproved) {
            broadcast(new ParticipantLeft($room->slug, $updated));
        }

        return $updated;
    }
}
