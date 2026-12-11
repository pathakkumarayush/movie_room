<?php

namespace App\Providers;

use App\Repositories\Contracts\ChatRepositoryInterface;
use App\Repositories\Contracts\ParticipantRepositoryInterface;
use App\Repositories\Contracts\PlaybackRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Repositories\Eloquent\EloquentChatRepository;
use App\Repositories\Eloquent\EloquentParticipantRepository;
use App\Repositories\Eloquent\EloquentPlaybackRepository;
use App\Repositories\Eloquent\EloquentRoomRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RoomRepositoryInterface::class, EloquentRoomRepository::class);
        $this->app->bind(ParticipantRepositoryInterface::class, EloquentParticipantRepository::class);
        $this->app->bind(PlaybackRepositoryInterface::class, EloquentPlaybackRepository::class);
        $this->app->bind(ChatRepositoryInterface::class, EloquentChatRepository::class);
    }
}
