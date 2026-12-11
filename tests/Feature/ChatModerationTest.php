<?php

namespace Tests\Feature;

use App\Events\ChatStatusUpdated;
use App\Events\MessageDeleted;
use App\Events\ParticipantMuted;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withCredentials();
    }

    public function test_host_can_delete_message_mute_participant_and_disable_chat(): void
    {
        Event::fake([MessageDeleted::class, ParticipantMuted::class, ChatStatusUpdated::class]);

        $host = User::factory()->create();
        $slug = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Moderation Room',
            'video_url' => 'https://example.com/video.mp4',
        ])->json('data.slug');

        $this->app['auth']->forgetGuards();

        $viewerResp = $this->postJson("/api/rooms/{$slug}/join", ['display_name' => 'Viewer']);
        $viewerId = $viewerResp->json('data.id');
        $viewerCookie = $viewerResp->getCookie('room_participant_'.$slug)->getValue();

        $msgId = $this->withCookie('room_participant_'.$slug, $viewerCookie)
            ->postJson("/api/rooms/{$slug}/messages", ['body' => 'Bad message'])
            ->json('data.id');

        // Viewer cannot delete message
        $this->withCookie('room_participant_'.$slug, $viewerCookie)
            ->deleteJson("/api/rooms/{$slug}/messages/{$msgId}")
            ->assertStatus(401);

        // Host deletes message
        $this->actingAs($host)
            ->deleteJson("/api/rooms/{$slug}/messages/{$msgId}")
            ->assertOk();
        Event::assertDispatched(MessageDeleted::class);

        // Host mutes viewer
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/participants/{$viewerId}/mute")
            ->assertOk()
            ->assertJsonPath('data.is_muted', true);
        Event::assertDispatched(ParticipantMuted::class);

        $this->app['auth']->forgetGuards();

        // Muted viewer blocked on backend
        $this->withCookie('room_participant_'.$slug, $viewerCookie)
            ->postJson("/api/rooms/{$slug}/messages", ['body' => 'Am I muted?'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'PARTICIPANT_MUTED');

        // Host unmutes viewer
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/participants/{$viewerId}/unmute")
            ->assertOk()
            ->assertJsonPath('data.is_muted', false);

        // Host disables chat
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/chat/disable")
            ->assertOk()
            ->assertJsonPath('data.chat_enabled', false);
        Event::assertDispatched(ChatStatusUpdated::class);

        $this->app['auth']->forgetGuards();

        // Sending while disabled returns ChatDisabledException
        $this->withCookie('room_participant_'.$slug, $viewerCookie)
            ->postJson("/api/rooms/{$slug}/messages", ['body' => 'Disabled check'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'CHAT_DISABLED');

        // Host re-enables chat
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/chat/enable")
            ->assertOk()
            ->assertJsonPath('data.chat_enabled', true);

        $this->app['auth']->forgetGuards();

        $this->withCookie('room_participant_'.$slug, $viewerCookie)
            ->postJson("/api/rooms/{$slug}/messages", ['body' => 'Back online!'])
            ->assertCreated();
    }
}
