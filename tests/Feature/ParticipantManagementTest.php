<?php

namespace Tests\Feature;

use App\Enums\ParticipantStatus;
use App\Events\ParticipantJoined;
use App\Events\ParticipantLeft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ParticipantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withCredentials();
    }

    public function test_guest_can_auto_join_and_leave_room_without_registration(): void
    {
        Event::fake([ParticipantJoined::class, ParticipantLeft::class]);

        $host = User::factory()->create();
        $slug = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Open Watch Party',
            'video_url' => 'https://example.com/video.mp4',
            'requires_approval' => false,
        ])->json('data.slug');

        $this->app['auth']->forgetGuards();

        $joinResp = $this->postJson("/api/rooms/{$slug}/join", [
            'display_name' => 'Guest Alex',
        ]);

        $joinResp->assertCreated()
            ->assertJsonPath('data.display_name', 'Guest Alex')
            ->assertJsonPath('data.status', 'approved')
            ->assertCookie('room_participant_'.$slug);

        $cookie = $joinResp->getCookie('room_participant_'.$slug)->getValue();
        Event::assertDispatched(ParticipantJoined::class);

        $this->withCookie('room_participant_'.$slug, $cookie)
            ->getJson("/api/rooms/{$slug}/participants")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withCookie('room_participant_'.$slug, $cookie)
            ->postJson("/api/rooms/{$slug}/leave")
            ->assertOk();

        Event::assertDispatched(ParticipantLeft::class);
    }

    public function test_approval_workflow_allows_host_to_approve_or_reject_pending_guest(): void
    {
        Event::fake([ParticipantJoined::class]);

        $host = User::factory()->create();
        $slug = $this->actingAs($host)->postJson('/api/rooms', [
            'name' => 'Private Screening',
            'video_url' => 'https://example.com/video.mp4',
            'requires_approval' => true,
        ])->json('data.slug');

        $this->app['auth']->forgetGuards();

        $guest1Resp = $this->postJson("/api/rooms/{$slug}/request-access", ['display_name' => 'Guest One']);
        $guest1Resp->assertStatus(202)->assertJsonPath('data.status', 'pending');
        $guest1Id = $guest1Resp->json('data.id');
        $guest1Cookie = $guest1Resp->getCookie('room_participant_'.$slug)->getValue();

        // Pending guest cannot fetch messages or playback
        $this->withCookie('room_participant_'.$slug, $guest1Cookie)
            ->getJson("/api/rooms/{$slug}/playback")
            ->assertForbidden();

        // Host approves Guest One
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/participants/{$guest1Id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->app['auth']->forgetGuards();

        $this->withCookie('room_participant_'.$slug, $guest1Cookie)
            ->getJson("/api/rooms/{$slug}/playback")
            ->assertOk();

        // Guest One cannot approve Guest Two
        $guest2Resp = $this->postJson("/api/rooms/{$slug}/request-access", ['display_name' => 'Guest Two']);
        $guest2Id = $guest2Resp->json('data.id');

        $this->withCookie('room_participant_'.$slug, $guest1Cookie)
            ->postJson("/api/rooms/{$slug}/participants/{$guest2Id}/approve")
            ->assertStatus(401);

        // Authenticated non-host viewer gets 403
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->withCookie('room_participant_'.$slug, $guest1Cookie)
            ->postJson("/api/rooms/{$slug}/participants/{$guest2Id}/approve")
            ->assertForbidden();

        // Host rejects Guest Two
        $this->actingAs($host)
            ->postJson("/api/rooms/{$slug}/participants/{$guest2Id}/reject")
            ->assertOk()
            ->assertJsonPath('data.status', ParticipantStatus::Rejected->value);
    }
}
