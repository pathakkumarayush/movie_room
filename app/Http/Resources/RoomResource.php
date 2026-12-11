<?php

namespace App\Http\Resources;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Room */
class RoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'video_url' => $this->video_url,
            'status' => $this->status->value,
            'requires_approval' => $this->requires_approval,
            'chat_enabled' => $this->chat_enabled,
            'share_url' => route('rooms.show', ['slug' => $this->slug]),
            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'playback' => $this->whenLoaded('playbackState', fn () => new PlaybackStateResource($this->playbackState)),
        ];
    }
}
