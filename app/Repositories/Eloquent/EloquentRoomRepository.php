<?php

namespace App\Repositories\Eloquent;

use App\Exceptions\RoomNotFoundException;
use App\Models\Room;
use App\Repositories\Contracts\RoomRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentRoomRepository implements RoomRepositoryInterface
{
    public function create(array $attributes): Room
    {
        return Room::create($attributes);
    }

    public function findBySlug(string $slug, array $relations = []): ?Room
    {
        return Room::query()
            ->when($relations !== [], fn ($q) => $q->with($relations))
            ->where('slug', $slug)
            ->first();
    }

    public function findBySlugOrFail(string $slug, array $relations = []): Room
    {
        $room = $this->findBySlug($slug, $relations);

        if (! $room) {
            throw new RoomNotFoundException;
        }

        return $room;
    }

    public function findForUpdateBySlug(string $slug): Room
    {
        $room = Room::query()
            ->where('slug', $slug)
            ->lockForUpdate()
            ->first();

        if (! $room) {
            throw new RoomNotFoundException;
        }

        return $room;
    }

    public function update(Room $room, array $attributes): Room
    {
        $room->fill($attributes);
        $room->save();

        return $room->refresh();
    }

    public function listByHost(int $hostUserId): Collection
    {
        return Room::query()
            ->where('host_user_id', $hostUserId)
            ->latest('id')
            ->get();
    }
}
