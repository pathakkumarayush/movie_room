<?php

namespace App\Events;

use App\Enums\ParticipantStatus;
use App\Models\Participant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ParticipantJoined implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $roomSlug,
        public readonly Participant $participant,
    ) {}

    public function broadcastOn(): array
    {
        if ($this->participant->status === ParticipantStatus::Pending) {
            return [
                new PrivateChannel('room.'.$this->roomSlug.'.host'),
            ];
        }

        if ($this->participant->status === ParticipantStatus::Rejected) {
            return [
                new PrivateChannel('participant.'.$this->participant->id),
            ];
        }

        return [
            new PresenceChannel('room.'.$this->roomSlug),
            new PrivateChannel('participant.'.$this->participant->id),
            new PrivateChannel('room.'.$this->roomSlug.'.host'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ParticipantJoined';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->participant->id,
            'display_name' => $this->participant->display_name,
            'role' => $this->participant->role->value,
            'status' => $this->participant->status->value,
            'is_muted' => $this->participant->is_muted,
            'joined_at' => $this->participant->joined_at?->toIso8601String(),
        ];
    }
}
