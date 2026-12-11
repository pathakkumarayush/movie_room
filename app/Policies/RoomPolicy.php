<?php

namespace App\Policies;

use App\Enums\ParticipantStatus;
use App\Models\Participant;
use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function view(?User $user, Room $room, ?Participant $participant = null): bool
    {
        if ($user !== null && (int) $room->host_user_id === (int) $user->id) {
            return true;
        }

        return $participant !== null
            && (int) $participant->room_id === (int) $room->id
            && $participant->status === ParticipantStatus::Approved;
    }

    public function update(User $user, Room $room): bool
    {
        return (int) $room->host_user_id === (int) $user->id;
    }

    public function controlPlayback(User $user, Room $room): bool
    {
        return (int) $room->host_user_id === (int) $user->id;
    }

    public function end(User $user, Room $room): bool
    {
        return (int) $room->host_user_id === (int) $user->id;
    }
}
