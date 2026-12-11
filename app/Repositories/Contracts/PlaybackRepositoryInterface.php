<?php

namespace App\Repositories\Contracts;

use App\Models\PlaybackState;

interface PlaybackRepositoryInterface
{
    public function createForRoom(int $roomId, array $attributes): PlaybackState;

    public function findByRoomId(int $roomId): ?PlaybackState;

    public function findForUpdateByRoomId(int $roomId): ?PlaybackState;

    public function update(PlaybackState $state, array $attributes): PlaybackState;
}
