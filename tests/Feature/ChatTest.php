<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withCredentials();
    }

    public function test_approved_participant_can_send_and_fetch_messages_safely(): void
    {
        Event::fake([MessageSent::class]);

        $host = User::factory()->create();
        $slug = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Chat Room',
            'video_url' => 'https://example.com/video.mp4',
        ])->json('data.slug');

        $this->app['auth']->forgetGuards();

        $joinResp = $this->postJson("/api/rooms/{$slug}/join", ['display_name' => 'Chatter']);
        $cookie = $joinResp->getCookie('room_participant_'.$slug)->getValue();

        $xssPayload = '<script>alert("xss")</script>';

        $sendResp = $this->withCookie('room_participant_'.$slug, $cookie)
            ->postJson("/api/rooms/{$slug}/messages", ['body' => $xssPayload]);

        $sendResp->assertCreated()
            ->assertJsonPath('data.body', $xssPayload)
            ->assertJsonPath('data.sender_name', 'Chatter');

        Event::assertDispatched(MessageSent::class);

        $this->withCookie('room_participant_'.$slug, $cookie)
            ->getJson("/api/rooms/{$slug}/messages")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_chat_endpoint_enforces_rate_limiting(): void
    {
        Event::fake([MessageSent::class]);

        $host = User::factory()->create();
        $slug = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Rate Limit Room',
            'video_url' => 'https://example.com/video.mp4',
        ])->json('data.slug');

        $this->app['auth']->forgetGuards();

        $joinResp = $this->postJson("/api/rooms/{$slug}/join", ['display_name' => 'Spammer']);
        $cookie = $joinResp->getCookie('room_participant_'.$slug)->getValue();

        for ($i = 0; $i < 30; $i++) {
            $this->withCookie('room_participant_'.$slug, $cookie)
                ->postJson("/api/rooms/{$slug}/messages", ['body' => "Message {$i}"])
                ->assertCreated();
        }

        $this->withCookie('room_participant_'.$slug, $cookie)
            ->postJson("/api/rooms/{$slug}/messages", ['body' => 'Too fast'])
            ->assertStatus(429);
    }
}
