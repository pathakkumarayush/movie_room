<?php

namespace Tests\Unit;

use App\Enums\PlaybackStatus;
use App\Models\PlaybackState;
use App\Repositories\Contracts\PlaybackRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\PlaybackService;
use App\Services\RoomService;
use Carbon\CarbonImmutable;
use Mockery;
use Tests\TestCase;

class PlaybackServiceTest extends TestCase
{
    public function test_effective_position_adds_elapsed_time_when_playing(): void
    {
        $service = new PlaybackService(
            Mockery::mock(PlaybackRepositoryInterface::class),
            new RoomService(Mockery::mock(RoomRepositoryInterface::class)),
        );

        $state = new PlaybackState([
            'status' => PlaybackStatus::Playing,
            'current_time_seconds' => 120.0,
            'playback_rate' => 1.0,
            'last_event_at' => CarbonImmutable::now()->subSeconds(5),
        ]);

        $effective = $service->calculateEffectivePosition($state);

        $this->assertGreaterThanOrEqual(124.5, $effective);
        $this->assertLessThanOrEqual(126.5, $effective);
    }

    public function test_effective_position_remains_static_when_paused_or_stopped(): void
    {
        $service = new PlaybackService(
            Mockery::mock(PlaybackRepositoryInterface::class),
            new RoomService(Mockery::mock(RoomRepositoryInterface::class)),
        );

        $paused = new PlaybackState([
            'status' => PlaybackStatus::Paused,
            'current_time_seconds' => 45.5,
            'playback_rate' => 1.0,
            'last_event_at' => CarbonImmutable::now()->subSeconds(10),
        ]);

        $stopped = new PlaybackState([
            'status' => PlaybackStatus::Stopped,
            'current_time_seconds' => 0.0,
            'playback_rate' => 1.0,
            'last_event_at' => CarbonImmutable::now()->subSeconds(10),
        ]);

        $this->assertSame(45.5, $service->calculateEffectivePosition($paused));
        $this->assertSame(0.0, $service->calculateEffectivePosition($stopped));
    }
}
