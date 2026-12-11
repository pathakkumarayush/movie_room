<?php

namespace App\Services;

use App\Enums\RoomStatus;
use App\Events\ChatStatusUpdated;
use App\Exceptions\RoomAlreadyEndedException;
use App\Models\Room;
use App\Repositories\Contracts\RoomRepositoryInterface;
use Illuminate\Support\Str;

class RoomService
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
    ) {}

    public function generateUniqueSlug(): string
    {
        do {
            $slug = Str::random(20);
        } while ($this->rooms->findBySlug($slug) !== null);

        return $slug;
    }

    public function assertNotEnded(Room $room): void
    {
        if ($room->isEnded()) {
            throw new RoomAlreadyEndedException;
        }
    }

    public function markActiveIfWaiting(Room $room): Room
    {
        if ($room->status === RoomStatus::Waiting) {
            return $this->rooms->update($room, [
                'status' => RoomStatus::Active,
                'started_at' => $room->started_at ?? now(),
            ]);
        }

        return $room;
    }

    public function updateSettings(Room $room, array $settings): Room
    {
        $this->assertNotEnded($room);

        $previousChatEnabled = $room->chat_enabled;

        $attributes = [];
        if (array_key_exists('requires_approval', $settings)) {
            $attributes['requires_approval'] = (bool) $settings['requires_approval'];
        }
        if (array_key_exists('chat_enabled', $settings)) {
            $attributes['chat_enabled'] = (bool) $settings['chat_enabled'];
        }

        if ($attributes === []) {
            return $room;
        }

        $updated = $this->rooms->update($room, $attributes);

        if ($updated->chat_enabled !== $previousChatEnabled) {
            broadcast(new ChatStatusUpdated($updated->slug, $updated->chat_enabled));
        }

        return $updated;
    }
}
