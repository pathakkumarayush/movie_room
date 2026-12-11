<?php

namespace App\Actions\Room;

use App\Enums\ParticipantRole;
use App\Enums\ParticipantStatus;
use App\Enums\PlaybackStatus;
use App\Enums\RoomStatus;
use App\Exceptions\InvalidPlaybackActionException;
use App\Models\Room;
use App\Models\User;
use App\Repositories\Contracts\ParticipantRepositoryInterface;
use App\Repositories\Contracts\PlaybackRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\ParticipantService;
use App\Services\RoomService;
use App\Services\VideoUrlValidator;
use Illuminate\Support\Facades\DB;

class CreateRoomAction
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly ParticipantRepositoryInterface $participants,
        private readonly PlaybackRepositoryInterface $playbacks,
        private readonly RoomService $roomService,
        private readonly ParticipantService $participantService,
        private readonly VideoUrlValidator $urlValidator,
    ) {}

    public function execute(User $host, array $data): Room
    {
        $videoUrl = trim((string) $data['video_url']);
        if (! $this->urlValidator->isValid($videoUrl)) {
            throw new InvalidPlaybackActionException('Please provide a valid public HTTP/HTTPS video URL.');
        }

        return DB::transaction(function () use ($host, $data, $videoUrl): Room {
            $room = $this->rooms->create([
                'slug' => $this->roomService->generateUniqueSlug(),
                'host_user_id' => $host->id,
                'name' => trim((string) $data['name']),
                'video_url' => $videoUrl,
                'status' => RoomStatus::Waiting,
                'requires_approval' => (bool) ($data['requires_approval'] ?? false),
                'chat_enabled' => (bool) ($data['chat_enabled'] ?? true),
            ]);

            $token = $this->participantService->issueToken();

            $hostParticipant = $this->participants->create([
                'room_id' => $room->id,
                'user_id' => $host->id,
                'display_name' => $host->name,
                'role' => ParticipantRole::Host,
                'status' => ParticipantStatus::Approved,
                'session_token_hash' => $token['hash'],
                'is_muted' => false,
                'joined_at' => now(),
                'last_seen_at' => now(),
            ]);

            $this->playbacks->createForRoom($room->id, [
                'status' => PlaybackStatus::Stopped,
                'current_time_seconds' => 0.0,
                'playback_rate' => 1.0,
                'version' => 1,
                'updated_by_participant_id' => $hostParticipant->id,
                'last_event_at' => now(),
            ]);

            return $room->load('playbackState');
        });
    }
}
