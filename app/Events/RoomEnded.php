<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomEnded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $roomSlug,
        public readonly string $endedAtIso,
        public readonly string $message = 'The host has ended this movie room session.',
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('room.'.$this->roomSlug),
        ];
    }

    public function broadcastAs(): string
    {
        return 'RoomEnded';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'room_slug' => $this->roomSlug,
            'ended_at' => $this->endedAtIso,
            'message' => $this->message,
        ];
    }
}
