<div class="card movie-card shadow mb-3">
    <div class="video-stage">
        <video
            id="room-video-player"
            src="{{ $room->video_url }}"
            preload="metadata"
            playsinline
            @if ($participant->isHost()) controls @endif
        ></video>
    </div>

    <div class="card-footer border-secondary d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div>
            Playback:
            <strong id="playback-status-label" class="text-info">{{ ucfirst($room->playbackState?->status?->value ?? 'stopped') }}</strong>
            <span class="text-secondary ms-2">
                Time: <span id="playback-time-label">00:00</span>
            </span>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button id="unmute-autoplay-btn" type="button" class="btn btn-warning btn-sm d-none">
                Click to Unmute Audio
            </button>
            @if (! $participant->isHost())
                <button id="viewer-resync-btn" type="button" class="btn btn-outline-info btn-sm">
                    Re-sync Player
                </button>
            @endif
        </div>
    </div>
</div>
