<?php

namespace Tests\Feature;

use App\Enums\PlaybackStatus;
use App\Enums\RoomStatus;
use App\Events\RoomEnded;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RoomLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withCredentials();
    }

    public function test_host_can_create_room_with_unique_slug_and_initial_state(): void
    {
        $host = User::factory()->create();

        $first = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Sci-Fi Night',
            'video_url' => 'https://example.com/movie.mp4',
            'requires_approval' => true,
            'chat_enabled' => true,
        ]);

        $second = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Comedy Night',
            'video_url' => 'https://example.com/movie2.mp4',
        ]);

        $first->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.requires_approval', true);

        $second->assertCreated();

        $slug1 = $first->json('data.slug');
        $slug2 = $second->json('data.slug');
        $this->assertNotSame($slug1, $slug2);
        $this->assertSame(20, strlen($slug1));

        $room = Room::where('slug', $slug1)->firstOrFail();
        $this->assertSame(PlaybackStatus::Stopped, $room->playbackState->status);
    }

    public function test_room_creation_rejects_unsafe_video_url(): void
    {
        $host = User::factory()->create();

        $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Bad Room',
            'video_url' => 'javascript:alert(1)',
        ])->assertUnprocessable();
    }

    public function test_viewer_cannot_update_settings_or_end_room(): void
    {
        $host = User::factory()->create();
        $roomResp = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Private Room',
            'video_url' => 'https://example.com/video.mp4',
        ]);
        $slug = $roomResp->json('data.slug');

        $otherUser = User::factory()->create();
        $joinResp = $this->actingAs($otherUser)->postJson("/api/rooms/{$slug}/join", [
            'display_name' => 'Viewer',
        ]);
        $cookie = $joinResp->getCookie('room_participant_'.$slug)->getValue();

        $this->actingAs($otherUser)
            ->withCookie('room_participant_'.$slug, $cookie)
            ->patchJson("/api/rooms/{$slug}/settings", ['requires_approval' => true])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->withCookie('room_participant_'.$slug, $cookie)
            ->postJson("/api/rooms/{$slug}/end")
            ->assertForbidden();
    }

    public function test_ending_room_stops_playback_disables_chat_broadcasts_and_blocks_operations(): void
    {
        Event::fake([RoomEnded::class]);

        $host = User::factory()->create();
        $roomResp = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Closing Room',
            'video_url' => 'https://example.com/video.mp4',
        ]);
        $slug = $roomResp->json('data.slug');

        $endResp = $this->actingAs($host)->postJson("/api/rooms/{$slug}/end");
        $endResp->assertOk()->assertJsonPath('data.status', 'ended');

        Event::assertDispatched(RoomEnded::class, fn (RoomEnded $e) => $e->roomSlug === $slug);

        $room = Room::where('slug', $slug)->firstOrFail();
        $this->assertSame(RoomStatus::Ended, $room->status);
        $this->assertFalse($room->chat_enabled);
        $this->assertSame(PlaybackStatus::Stopped, $room->playbackState->status);

        // Subsequent operations must return 409 RoomAlreadyEndedException
        $this->actingAs($host)->postJson("/api/rooms/{$slug}/playback/play")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ROOM_ALREADY_ENDED');

        $this->actingAs($host)->postJson("/api/rooms/{$slug}/messages", ['body' => 'Hello'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ROOM_ALREADY_ENDED');

        $this->postJson("/api/rooms/{$slug}/join", ['display_name' => 'Late Guest'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ROOM_ALREADY_ENDED');
    }
}
