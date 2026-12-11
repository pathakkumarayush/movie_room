<?php

namespace App\Actions\Chat;

use App\Events\MessageSent;
use App\Models\ChatMessage;
use App\Models\Participant;
use App\Repositories\Contracts\ChatRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\ChatService;
use Illuminate\Support\Facades\DB;

class SendChatMessageAction
{
    public function __construct(
        private readonly RoomRepositoryInterface $rooms,
        private readonly ChatRepositoryInterface $chats,
        private readonly ChatService $chatService,
    ) {}

    public function execute(string $roomSlug, Participant $sender, string $rawBody): ChatMessage
    {
        return DB::transaction(function () use ($roomSlug, $sender, $rawBody): ChatMessage {
            $room = $this->rooms->findBySlugOrFail($roomSlug);
            $this->chatService->assertCanSend($room, $sender);

            $body = $this->chatService->sanitizeBody($rawBody);

            $message = $this->chats->create([
                'room_id' => $room->id,
                'participant_id' => $sender->id,
                'body' => $body,
            ]);

            broadcast(new MessageSent($room->slug, $message));

            return $message;
        });
    }
}
