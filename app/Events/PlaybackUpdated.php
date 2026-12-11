<?php

namespace App\Events;

use App\Enums\PlaybackActionType;
use App\Models\PlaybackState;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlaybackUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $roomSlug,
        public readonly PlaybackState $playbackState,
        public readonly PlaybackActionType $action,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('room.'.$this->roomSlug),
        ];
    }

    public function broadcastAs(): string
    {
        return 'PlaybackUpdated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'version' => $this->playbackState->version,
            'action' => $this->action->value,
            'status' => $this->playbackState->status->value,
            'current_time_seconds' => (float) $this->playbackState->current_time_seconds,
            'playback_rate' => (float) $this->playbackState->playback_rate,
            'server_timestamp_ms' => (int) round(($this->playbackState->last_event_at?->getTimestampMs()) ?? (microtime(true) * 1000)),
        ];
    }
}
