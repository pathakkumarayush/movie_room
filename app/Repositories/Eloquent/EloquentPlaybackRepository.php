<?php

namespace App\Repositories\Eloquent;

use App\Models\PlaybackState;
use App\Repositories\Contracts\PlaybackRepositoryInterface;

class EloquentPlaybackRepository implements PlaybackRepositoryInterface
{
    public function createForRoom(int $roomId, array $attributes): PlaybackState
    {
        return PlaybackState::create([
            ...$attributes,
            'room_id' => $roomId,
        ]);
    }

    public function findByRoomId(int $roomId): ?PlaybackState
    {
        return PlaybackState::query()
            ->where('room_id', $roomId)
            ->first();
    }

    public function findForUpdateByRoomId(int $roomId): ?PlaybackState
    {
        return PlaybackState::query()
            ->where('room_id', $roomId)
            ->lockForUpdate()
            ->first();
    }

    public function update(PlaybackState $state, array $attributes): PlaybackState
    {
        $state->fill($attributes);
        $state->save();

        return $state->refresh();
    }
}
