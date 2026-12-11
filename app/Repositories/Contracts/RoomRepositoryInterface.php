<?php

namespace App\Repositories\Contracts;

use App\Models\Room;
use Illuminate\Support\Collection;

interface RoomRepositoryInterface
{
    public function create(array $attributes): Room;

    public function findBySlug(string $slug, array $relations = []): ?Room;

    public function findBySlugOrFail(string $slug, array $relations = []): Room;

    public function findForUpdateBySlug(string $slug): Room;

    public function update(Room $room, array $attributes): Room;

    public function listByHost(int $hostUserId): Collection;
}
