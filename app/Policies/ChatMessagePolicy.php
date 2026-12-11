<?php

namespace App\Policies;

use App\Enums\ParticipantStatus;
use App\Models\Participant;
use App\Models\Room;
use App\Models\User;

class ChatMessagePolicy
{
    public function create(?User $user, Room $room, ?Participant $participant): bool
    {
        if ($participant === null || (int) $participant->room_id !== (int) $room->id) {
            return false;
        }

        return $participant->status === ParticipantStatus::Approved
            && ! $participant->is_muted
            && $room->chat_enabled
            && ! $room->isEnded();
    }

    public function delete(User $user, Room $room): bool
    {
        return (int) $room->host_user_id === (int) $user->id;
    }
}
