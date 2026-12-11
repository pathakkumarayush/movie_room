<?php

namespace Database\Factories;

use App\Enums\ParticipantRole;
use App\Enums\ParticipantStatus;
use App\Models\Participant;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    protected $model = Participant::class;

    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'user_id' => null,
            'display_name' => fake()->firstName(),
            'role' => ParticipantRole::Viewer,
            'status' => ParticipantStatus::Approved,
            'session_token_hash' => hash('sha256', bin2hex(random_bytes(32))),
            'is_muted' => false,
            'muted_at' => null,
            'joined_at' => now(),
            'last_seen_at' => now(),
            'left_at' => null,
        ];
    }
}
