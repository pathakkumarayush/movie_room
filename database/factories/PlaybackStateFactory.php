<?php

namespace Database\Factories;

use App\Enums\PlaybackStatus;
use App\Models\PlaybackState;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaybackState>
 */
class PlaybackStateFactory extends Factory
{
    protected $model = PlaybackState::class;

    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'status' => PlaybackStatus::Stopped,
            'current_time_seconds' => 0.0,
            'playback_rate' => 1.0,
            'version' => 1,
            'updated_by_participant_id' => null,
            'last_event_at' => now(),
        ];
    }
}
