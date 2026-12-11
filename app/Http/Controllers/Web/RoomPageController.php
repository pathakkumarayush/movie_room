<?php

namespace App\Http\Controllers\Web;

use App\Actions\Room\CreateRoomAction;
use App\Enums\ParticipantStatus;
use App\Exceptions\RoomAlreadyEndedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Room\CreateRoomRequest;
use App\Http\Resources\PlaybackStateResource;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Services\ParticipantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomPageController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return $request->user() !== null
            ? redirect()->route('rooms.create')
            : redirect()->route('login');
    }

    public function create(): View
    {
        return view('rooms.create');
    }

    public function store(CreateRoomRequest $request, CreateRoomAction $action): RedirectResponse
    {
        $room = $action->execute($request->user(), $request->validated());

        return redirect()
            ->route('rooms.show', ['slug' => $room->slug])
            ->with('status', 'Movie room created! Share the invite link with your guests.');
    }

    public function show(
        string $slug,
        Request $request,
        RoomRepositoryInterface $rooms,
        ParticipantService $participantService,
    ): View {
        $room = $rooms->findBySlugOrFail($slug, ['playbackState']);

        if ($room->isEnded()) {
            throw new RoomAlreadyEndedException;
        }

        $participant = $participantService->resolveCurrentParticipant($room, $request);

        if ($participant === null || ! $participant->isApproved()) {
            return view('rooms.join', [
                'room' => $room,
                'participant' => $participant,
                'isPending' => $participant?->status === ParticipantStatus::Pending,
                'isRejected' => $participant?->status === ParticipantStatus::Rejected,
            ]);
        }

        $playbackData = $room->playbackState !== null
            ? (new PlaybackStateResource($room->playbackState))->resolve($request)
            : null;

        $roomContext = [
            'room' => [
                'slug' => $room->slug,
                'name' => $room->name,
                'videoUrl' => $room->video_url,
                'status' => $room->status->value,
                'requiresApproval' => $room->requires_approval,
                'chatEnabled' => $room->chat_enabled,
                'shareUrl' => route('rooms.show', ['slug' => $room->slug]),
            ],
            'participant' => [
                'id' => $participant->id,
                'displayName' => $participant->display_name,
                'role' => $participant->role->value,
                'isHost' => $participant->isHost(),
                'isMuted' => $participant->is_muted,
            ],
            'playback' => $playbackData,
        ];

        return view('rooms.show', [
            'room' => $room,
            'participant' => $participant,
            'roomContext' => $roomContext,
        ]);
    }
}
