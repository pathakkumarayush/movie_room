<?php

namespace App\Actions\Participant;

use App\Enums\ParticipantRole;
use App\Enums\ParticipantStatus;
use App\Events\ParticipantJoined;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Models\Participant;
use App\Repositories\Contracts\ParticipantRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\ParticipantService;
use App\Services\RoomService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JoinRoomAction
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly ParticipantRepositoryInterface $participants,
        private readonly RoomService $roomService,
        private readonly ParticipantService $participantService,
    ) {}

    /**
     * @return array{participant: Participant, raw_token: ?string}
     */
    public function execute(string $roomSlug, string $displayName, Request $request): array
    {
        return DB::transaction(function () use ($roomSlug, $displayName, $request): array {
            $room = $this->rooms->findBySlugOrFail($roomSlug);
            $this->roomService->assertNotEnded($room);

            $existing = $this->participantService->resolveCurrentParticipant($room, $request);
            if ($existing !== null) {
                if ($existing->status === ParticipantStatus::Rejected) {
                    throw new UnauthorizedRoomActionException('Your request to join this room was declined by the host.');
                }

                if ($existing->status !== ParticipantStatus::Left) {
                    return [
                        'participant' => $existing,
                        'raw_token' => null,
                    ];
                }
            }

            $user = $request->user();
            $token = $this->participantService->issueToken();
            $status = $room->requires_approval ? ParticipantStatus::Pending : ParticipantStatus::Approved;
            $now = now();
            $cleanName = trim($displayName);

            if ($user !== null) {
                $existingByUser = $this->participants->findByRoomAndUser($room->id, $user->id);
                if ($existingByUser !== null) {
                    $updated = $this->participants->update($existingByUser, [
                        'display_name' => $cleanName,
                        'status' => $status,
                        'session_token_hash' => $token['hash'],
                        'joined_at' => $status === ParticipantStatus::Approved ? $now : null,
                        'last_seen_at' => $now,
                        'left_at' => null,
                    ]);

                    broadcast(new ParticipantJoined($room->slug, $updated));

                    return [
                        'participant' => $updated,
                        'raw_token' => $token['raw'],
                    ];
                }
            }

            $participant = $this->participants->create([
                'room_id' => $room->id,
                'user_id' => $user?->id,
                'display_name' => $cleanName,
                'role' => ParticipantRole::Viewer,
                'status' => $status,
                'session_token_hash' => $token['hash'],
                'is_muted' => false,
                'joined_at' => $status === ParticipantStatus::Approved ? $now : null,
                'last_seen_at' => $now,
            ]);

            broadcast(new ParticipantJoined($room->slug, $participant));

            return [
                'participant' => $participant,
                'raw_token' => $token['raw'],
            ];
        });
    }
}
