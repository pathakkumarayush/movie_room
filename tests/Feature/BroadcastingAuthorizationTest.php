<?php

namespace Tests\Feature;

use App\Events\ParticipantJoined;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BroadcastingAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withCredentials();

        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
        ]);

        app(BroadcastManager::class)->purge('reverb');
        require base_path('routes/channels.php');
    }

    public function test_host_and_approved_guest_channel_authorization_rules(): void
    {
        Event::fake([ParticipantJoined::class]);

        $host = User::factory()->create();
        $slug = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Broadcast Auth Room',
            'video_url' => 'https://example.com/video.mp4',
            'requires_approval' => true,
        ])->json('data.slug');

        // Host can authorize presence room and private host channel
        $this->actingAs($host)->post('/broadcasting/auth', [
            'channel_name' => "presence-room.{$slug}",
            'socket_id' => '1234.5678',
        ])->assertOk();

        $this->actingAs($host)->post('/broadcasting/auth', [
            'channel_name' => "private-room.{$slug}.host",
            'socket_id' => '1234.5678',
        ])->assertOk();

        // Clear auth guard so guest requests have no authenticated User
        $this->actingAsGuest();

        $guestResp = $this->postJson("/api/rooms/{$slug}/request-access", ['display_name' => 'Guest']);
        $guestResp->assertStatus(202);
        $guestId = $guestResp->json('data.id');
        $guestCookie = $guestResp->getCookie('room_participant_'.$slug)->getValue();

        // Pending guest CAN subscribe to their personal participant channel
        $this->withCookie('room_participant_'.$slug, $guestCookie)
            ->post('/broadcasting/auth', [
                'channel_name' => "private-participant.{$guestId}",
                'socket_id' => '2345.6789',
            ])->assertOk();

        // Pending guest CANNOT subscribe to presence-room yet
        $this->withCookie('room_participant_'.$slug, $guestCookie)
            ->post('/broadcasting/auth', [
                'channel_name' => "presence-room.{$slug}",
                'socket_id' => '2345.6789',
            ])->assertForbidden();

        // Host approves guest
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/participants/{$guestId}/approve")
            ->assertOk();
        $this->actingAsGuest();

        // Approved guest CAN now subscribe to presence-room
        $this->withCookie('room_participant_'.$slug, $guestCookie)
            ->post('/broadcasting/auth', [
                'channel_name' => "presence-room.{$slug}",
                'socket_id' => '2345.6789',
            ])->assertOk();

        // Approved guest CANNOT subscribe to host-only channel
        $this->withCookie('room_participant_'.$slug, $guestCookie)
            ->post('/broadcasting/auth', [
                'channel_name' => "private-room.{$slug}.host",
                'socket_id' => '2345.6789',
            ])->assertForbidden();
    }
}
