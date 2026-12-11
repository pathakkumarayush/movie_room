<?php

namespace Database\Factories;

use App\Models\ChatMessage;
use App\Models\Participant;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatMessage>
 */
class ChatMessageFactory extends Factory
{
    protected $model = ChatMessage::class;

    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'participant_id' => Participant::factory(),
            'body' => fake()->sentence(),
            'deleted_by_participant_id' => null,
        ];
    }
}
