<?php

namespace App\Policies;

use App\Enums\ParticipantRole;
use App\Models\Participant;
use App\Models\Room;
use App\Models\User;

class ParticipantPolicy
{
    public function approve(User $user, Participant $target, Room $room): bool
    {
        return (int) $room->host_user_id === (int) $user->id
            && (int) $target->room_id === (int) $room->id
            && $target->role !== ParticipantRole::Host;
    }

    public function reject(User $user, Participant $target, Room $room): bool
    {
        return $this->approve($user, $target, $room);
    }

    public function mute(User $user, Participant $target, Room $room): bool
    {
        return $this->approve($user, $target, $room);
    }
}
