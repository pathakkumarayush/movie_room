<?php

namespace App\Services;

use App\Enums\PlaybackActionType;
use App\Enums\PlaybackStatus;
use App\Exceptions\InvalidPlaybackActionException;
use App\Models\Participant;
use App\Models\PlaybackState;
use App\Models\Room;
use App\Repositories\Contracts\PlaybackRepositoryInterface;

class PlaybackService
{
    public function __construct(
        private readonly PlaybackRepositoryInterface $playbacks,
        private readonly RoomService $roomService,
    ) {}

    public function calculateEffectivePosition(PlaybackState $state): float
    {
        $base = (float) $state->current_time_seconds;

        if ($state->status !== PlaybackStatus::Playing || $state->last_event_at === null) {
            return round($base, 3);
        }

        $nowMs = microtime(true) * 1000;
        $eventMs = (float) $state->last_event_at->getTimestampMs();
        $elapsedSeconds = max(0.0, ($nowMs - $eventMs) / 1000.0);

        return round($base + ($elapsedSeconds * (float) $state->playback_rate), 3);
    }

    public function applyAction(
        Room $room,
        PlaybackState $state,
        Participant $actor,
        PlaybackActionType $action,
        ?float $positionSeconds = null,
    ): PlaybackState {
        $this->roomService->assertNotEnded($room);

        if ($positionSeconds !== null && $positionSeconds < 0) {
            throw new InvalidPlaybackActionException('Playback position cannot be negative.');
        }

        $now = now();

        $attributes = match ($action) {
            PlaybackActionType::Play => [
                'status' => PlaybackStatus::Playing,
                'current_time_seconds' => $positionSeconds ?? $this->calculateEffectivePosition($state),
                'last_event_at' => $now,
                'updated_by_participant_id' => $actor->id,
                'version' => $state->version + 1,
            ],
            PlaybackActionType::Pause => $this->buildPauseAttributes($state, $actor, $positionSeconds, $now),
            PlaybackActionType::Stop => [
                'status' => PlaybackStatus::Stopped,
                'current_time_seconds' => 0.0,
                'last_event_at' => $now,
                'updated_by_participant_id' => $actor->id,
                'version' => $state->version + 1,
            ],
            PlaybackActionType::Seek => $this->buildSeekAttributes($state, $actor, $positionSeconds, $now),
        };

        return $this->playbacks->update($state, $attributes);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPauseAttributes(
        PlaybackState $state,
        Participant $actor,
        ?float $positionSeconds,
        \DateTimeInterface $now,
    ): array {
        if ($state->status === PlaybackStatus::Stopped) {
            throw new InvalidPlaybackActionException('Cannot pause playback when the video is stopped.');
        }

        return [
            'status' => PlaybackStatus::Paused,
            'current_time_seconds' => $positionSeconds ?? $this->calculateEffectivePosition($state),
            'last_event_at' => $now,
            'updated_by_participant_id' => $actor->id,
            'version' => $state->version + 1,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSeekAttributes(
        PlaybackState $state,
        Participant $actor,
        ?float $positionSeconds,
        \DateTimeInterface $now,
    ): array {
        if ($positionSeconds === null) {
            throw new InvalidPlaybackActionException('Seek position is required.');
        }

        return [
            'status' => $state->status === PlaybackStatus::Stopped ? PlaybackStatus::Paused : $state->status,
            'current_time_seconds' => round($positionSeconds, 3),
            'last_event_at' => $now,
            'updated_by_participant_id' => $actor->id,
            'version' => $state->version + 1,
        ];
    }
}
