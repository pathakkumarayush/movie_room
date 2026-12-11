<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'slug' => Str::random(20),
            'host_user_id' => User::factory(),
            'name' => fake()->sentence(3),
            'video_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
            'status' => RoomStatus::Waiting,
            'requires_approval' => false,
            'chat_enabled' => true,
            'started_at' => null,
            'ended_at' => null,
        ];
    }
}
