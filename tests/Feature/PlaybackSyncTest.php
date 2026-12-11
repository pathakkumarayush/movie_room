<?php

namespace Tests\Feature;

use App\Events\PlaybackUpdated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PlaybackSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withCredentials();
    }

    public function test_host_controls_playback_with_incrementing_versions_and_viewer_is_blocked(): void
    {
        Event::fake([PlaybackUpdated::class]);

        $host = User::factory()->create();
        $slug = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Sync Room',
            'video_url' => 'https://example.com/video.mp4',
        ])->json('data.slug');

        $viewer = User::factory()->create();
        $joinResp = $this->actingAs($viewer)->postJson("/api/rooms/{$slug}/join", [
            'display_name' => 'Viewer',
        ]);
        $viewerCookie = $joinResp->getCookie('room_participant_'.$slug)->getValue();

        // Pausing while stopped is invalid (422)
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/playback/pause")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_PLAYBACK_ACTION');

        // Play
        $playResp = $this->actingAs($host)->postJson("/api/rooms/{$slug}/playback/play");
        $playResp->assertOk()
            ->assertJsonPath('data.status', 'playing')
            ->assertJsonPath('data.version', 2);

        // Seek
        $seekResp = $this->actingAs($host)->postJson("/api/rooms/{$slug}/playback/seek", [
            'position_seconds' => 145.5,
        ]);
        $seekResp->assertOk()
            ->assertJsonPath('data.current_time_seconds', 145.5)
            ->assertJsonPath('data.version', 3);

        // Pause
        $this->actingAs($host)->postJson("/api/rooms/{$slug}/playback/pause", [
            'position_seconds' => 150.0,
        ])->assertOk()->assertJsonPath('data.status', 'paused')->assertJsonPath('data.version', 4);

        // Stop
        $this->actingAs($host)->postJson("/api/rooms/{$slug}/playback/stop")
            ->assertOk()->assertJsonPath('data.status', 'stopped')->assertJsonPath('data.version', 5);

        Event::assertDispatchedTimes(PlaybackUpdated::class, 4);

        // Viewer blocked from controlling playback
        $this->actingAs($viewer)
            ->withCookie('room_participant_'.$slug, $viewerCookie)
            ->postJson("/api/rooms/{$slug}/playback/play")
            ->assertForbidden();

        // Viewer can read authoritative playback state for late join / reconnection
        $this->actingAs($viewer)
            ->withCookie('room_participant_'.$slug, $viewerCookie)
            ->getJson("/api/rooms/{$slug}/playback")
            ->assertOk()
            ->assertJsonPath('data.version', 5);
    }
}
