<?php

namespace App\Http\Resources;

use App\Models\PlaybackState;
use App\Services\PlaybackService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PlaybackState */
class PlaybackStateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $effectivePosition = app(PlaybackService::class)->calculateEffectivePosition($this->resource);

        return [
            'status' => $this->status->value,
            'current_time_seconds' => (float) $this->current_time_seconds,
            'effective_time_seconds' => $effectivePosition,
            'playback_rate' => (float) $this->playback_rate,
            'version' => $this->version,
            'server_timestamp_ms' => (int) round(microtime(true) * 1000),
            'last_event_at' => $this->last_event_at?->toIso8601String(),
        ];
    }
}
