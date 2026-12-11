<?php

use App\Enums\ParticipantStatus;
use App\Models\Participant;
use App\Models\User;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\ParticipantService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('room.{slug}', function ($user, string $slug) {
    $room = app(RoomRepositoryInterface::class)->findBySlug($slug);
    if ($room === null || $room->isEnded()) {
        return false;
    }

    $participant = request()->attributes->get('broadcast_participant');
    if (! $participant instanceof Participant) {
        $participant = app(ParticipantService::class)->resolveCurrentParticipant($room, request());
    }

    if ($participant === null || (int) $participant->room_id !== (int) $room->id) {
        return false;
    }

    if ($participant->status !== ParticipantStatus::Approved) {
        return false;
    }

    return [
        'id' => $participant->id,
        'display_name' => $participant->display_name,
        'role' => $participant->role->value,
        'is_muted' => $participant->is_muted,
    ];
});

Broadcast::channel('room.{slug}.host', function ($user, string $slug) {
    if (! $user instanceof User) {
        return false;
    }

    $room = app(RoomRepositoryInterface::class)->findBySlug($slug);
    if ($room === null || $room->isEnded()) {
        return false;
    }

    return (int) $room->host_user_id === (int) $user->id;
});

Broadcast::channel('participant.{participantId}', function ($user, int $participantId) {
    $guestParticipant = request()->attributes->get('broadcast_participant');
    if ($guestParticipant instanceof Participant) {
        return (int) $guestParticipant->id === $participantId;
    }

    $participant = Participant::with('room')->find($participantId);
    if ($participant === null || $participant->room === null) {
        return false;
    }

    $resolved = app(ParticipantService::class)->resolveCurrentParticipant($participant->room, request());

    return $resolved !== null && (int) $resolved->id === $participantId;
});
