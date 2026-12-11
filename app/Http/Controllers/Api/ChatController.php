<?php

namespace App\Http\Controllers\Api;

use App\Actions\Chat\ModerateChatAction;
use App\Actions\Chat\SendChatMessageAction;
use App\Exceptions\UnauthorizedRoomActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\SendMessageRequest;
use App\Http\Resources\ChatMessageResource;
use App\Models\ChatMessage;
use App\Models\Participant;
use App\Models\Room;
use App\Repositories\Contracts\ChatRepositoryInterface;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(
        Request $request,
        ChatRepositoryInterface $chats,
        ChatService $chatService,
    ): JsonResponse {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        $chatService->assertCanRead($room, $participant);

        $messages = $chats->listRecentByRoom($room->id, 50);

        return response()->json([
            'success' => true,
            'data' => ChatMessageResource::collection($messages),
        ]);
    }

    public function store(SendMessageRequest $request, SendChatMessageAction $action): JsonResponse
    {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        $message = $action->execute($room->slug, $participant, $request->validated('body'));

        return response()->json([
            'success' => true,
            'data' => new ChatMessageResource($message),
        ], 201);
    }

    public function destroy(
        Request $request,
        string $slug,
        int $messageId,
        ModerateChatAction $action,
    ): JsonResponse {
        /** @var Room $room */
        $room = $request->attributes->get('room');
        /** @var Participant $actor */
        $actor = $request->attributes->get('participant');

        if ($request->user()?->cannot('delete', [ChatMessage::class, $room]) ?? true) {
            throw new UnauthorizedRoomActionException('Only the room host can delete chat messages.');
        }

        $deletedId = $action->deleteMessage($room, $actor, $messageId);

        return response()->json([
            'success' => true,
            'data' => ['deleted_message_id' => $deletedId],
        ]);
    }

    public function enable(Request $request, ModerateChatAction $action): JsonResponse
    {
        return $this->toggleChat($request, $action, true);
    }

    public function disable(Request $request, ModerateChatAction $action): JsonResponse
    {
        return $this->toggleChat($request, $action, false);
    }

    private function toggleChat(Request $request, ModerateChatAction $action, bool $enabled): JsonResponse
    {
        /** @var Room $room */
        $room = $request->attributes->get('room');

        if ($request->user()?->cannot('update', $room) ?? true) {
            throw new UnauthorizedRoomActionException('Only the room host can change chat availability.');
        }

        $updated = $action->setChatEnabled($room, $enabled);

        return response()->json([
            'success' => true,
            'data' => ['chat_enabled' => $updated->chat_enabled],
        ]);
    }
}
