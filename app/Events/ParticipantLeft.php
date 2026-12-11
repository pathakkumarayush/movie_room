<?php

namespace App\Events;

use App\Models\Participant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ParticipantLeft implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $roomSlug,
        public readonly Participant $participant,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('room.'.$this->roomSlug),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ParticipantLeft';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'participant_id' => $this->participant->id,
            'display_name' => $this->participant->display_name,
            'left_at' => $this->participant->left_at?->toIso8601String(),
        ];
    }
}
