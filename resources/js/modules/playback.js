import { apiRequest } from './api';

const DRIFT_THRESHOLD_SECONDS = 1.5;

function formatSeconds(seconds) {
    const safe = Math.max(0, Math.floor(Number(seconds) || 0));
    const mins = String(Math.floor(safe / 60)).padStart(2, '0');
    const secs = String(safe % 60).padStart(2, '0');
    return `${mins}:${secs}`;
}

/**
 * Synchronizes HTML5 <video> with authoritative backend playback state.
 * - `isApplyingRemoteState` prevents programmatic video updates from firing host API loops.
 * - `lastVersion` drops out-of-order/stale WebSocket events.
 * - `NotAllowedError` falls back to muted playback so late-joining viewers stay synced.
 */
export function initPlayback(roomContext, onAlert) {
    const video = document.getElementById('room-video-player');
    const statusLabel = document.getElementById('playback-status-label');
    const timeLabel = document.getElementById('playback-time-label');
    const unmuteBtn = document.getElementById('unmute-autoplay-btn');
    const resyncBtn = document.getElementById('viewer-resync-btn');

    const playBtn = document.getElementById('host-play-btn');
    const pauseBtn = document.getElementById('host-pause-btn');
    const stopBtn = document.getElementById('host-stop-btn');
    const seekRange = document.getElementById('host-seek-range');
    const durationLabel = document.getElementById('host-duration-label');

    if (!video) {
        return null;
    }

    const slug = roomContext.room.slug;
    const isHost = Boolean(roomContext.participant.isHost);
    let lastVersion = 0;
    let isApplyingRemoteState = false;
    let authoritativeState = roomContext.playback || null;
    let isLockedEnded = false;

    function computeExpectedPosition(state) {
        const base = Number(state.effective_time_seconds ?? state.current_time_seconds ?? 0);
        if (state.status !== 'playing') {
            return base;
        }

        // If `effective_time_seconds` came from REST, server already added elapsed time up to `server_timestamp_ms`.
        const rate = Number(state.playback_rate ?? 1);
        const nowMs = Date.now();
        const serverMs = Number(state.server_timestamp_ms ?? nowMs);
        const networkDeltaSec = Math.max(0, (nowMs - serverMs) / 1000);

        return base + networkDeltaSec * rate;
    }

    async function applyRemoteState(state, forceSeek = false) {
        if (!state || isLockedEnded) {
            return;
        }

        const version = Number(state.version ?? 0);
        if (!forceSeek && version <= lastVersion) {
            return;
        }
        lastVersion = Math.max(lastVersion, version);
        authoritativeState = state;

        if (statusLabel) {
            statusLabel.textContent = state.status.charAt(0).toUpperCase() + state.status.slice(1);
        }

        const targetTime = computeExpectedPosition(state);
        isApplyingRemoteState = true;

        try {
            if (state.status === 'stopped') {
                video.pause();
                video.currentTime = 0;
            } else {
                const drift = Math.abs(video.currentTime - targetTime);
                if (forceSeek || drift > DRIFT_THRESHOLD_SECONDS) {
                    video.currentTime = targetTime;
                }

                if (state.status === 'playing') {
                    video.playbackRate = Number(state.playback_rate ?? 1);
                    try {
                        await video.play();
                    } catch (err) {
                        if (err.name === 'NotAllowedError') {
                            video.muted = true;
                            unmuteBtn?.classList.remove('d-none');
                            await video.play().catch(() => {});
                        }
                    }
                } else if (state.status === 'paused') {
                    video.pause();
                }
            }
        } finally {
            setTimeout(() => {
                isApplyingRemoteState = false;
            }, 50);
        }
    }

    async function sendHostAction(endpoint, body = {}) {
        if (!isHost || isLockedEnded) {
            return;
        }

        try {
            const response = await apiRequest(`/api/rooms/${slug}/playback/${endpoint}`, {
                method: 'POST',
                body,
            });
            await applyRemoteState(response.data, true);
        } catch (err) {
            onAlert?.(err.message);
        }
    }

    unmuteBtn?.addEventListener('click', () => {
        video.muted = false;
        unmuteBtn.classList.add('d-none');
    });

    video.addEventListener('loadedmetadata', () => {
        if (seekRange && Number.isFinite(video.duration)) {
            seekRange.max = String(Math.floor(video.duration));
        }
        if (authoritativeState) {
            applyRemoteState(authoritativeState, true);
        }
    });

    video.addEventListener('timeupdate', () => {
        if (timeLabel) {
            timeLabel.textContent = formatSeconds(video.currentTime);
        }
        if (seekRange && !isApplyingRemoteState && document.activeElement !== seekRange) {
            seekRange.value = String(Math.floor(video.currentTime));
        }
        if (durationLabel && Number.isFinite(video.duration)) {
            durationLabel.textContent = `${formatSeconds(video.currentTime)} / ${formatSeconds(video.duration)}`;
        }
    });

    video.addEventListener('error', () => {
        onAlert?.('Unable to load the video stream. Ensure the URL points to a valid browser-playable media file.');
    });

    if (isHost) {
        playBtn?.addEventListener('click', () => sendHostAction('play'));
        pauseBtn?.addEventListener('click', () => sendHostAction('pause', { position_seconds: video.currentTime }));
        stopBtn?.addEventListener('click', () => sendHostAction('stop'));
        seekRange?.addEventListener('change', () => {
            sendHostAction('seek', { position_seconds: Number(seekRange.value) });
        });

        // Native HTML5 controls sync
        video.addEventListener('play', () => {
            if (!isApplyingRemoteState) {
                sendHostAction('play');
            }
        });
        video.addEventListener('pause', () => {
            if (!isApplyingRemoteState && !video.ended) {
                sendHostAction('pause', { position_seconds: video.currentTime });
            }
        });
        video.addEventListener('seeked', () => {
            if (!isApplyingRemoteState) {
                sendHostAction('seek', { position_seconds: video.currentTime });
            }
        });
    } else {
        // Viewers cannot control playback; snap back if local UI attempts to diverge.
        video.addEventListener('pause', () => {
            if (!isApplyingRemoteState && authoritativeState?.status === 'playing' && !isLockedEnded) {
                applyRemoteState(authoritativeState, true);
            }
        });
        video.addEventListener('seeking', () => {
            if (!isApplyingRemoteState && authoritativeState && !isLockedEnded) {
                applyRemoteState(authoritativeState, true);
            }
        });

        resyncBtn?.addEventListener('click', () => resyncFromServer());
    }

    async function resyncFromServer() {
        if (isLockedEnded) {
            return;
        }
        try {
            const response = await apiRequest(`/api/rooms/${slug}/playback`);
            await applyRemoteState(response.data, true);
        } catch (err) {
            onAlert?.(err.message);
        }
    }

    if (authoritativeState) {
        applyRemoteState(authoritativeState, true);
    }

    return {
        handlePlaybackUpdated: (event) => applyRemoteState(event, true),
        resyncFromServer,
        lockEnded() {
            isLockedEnded = true;
            isApplyingRemoteState = true;
            video.pause();
            video.currentTime = 0;
            if (statusLabel) {
                statusLabel.textContent = 'Ended';
            }
        },
    };
}
