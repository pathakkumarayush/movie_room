import { apiRequest } from './api';
import { initChat } from './chat';
import { initPlayback } from './playback';
import { connectRoomChannels } from './websocket';

export function initRoom(roomContext, initRoomParticipants) {
    const slug = roomContext.room.slug;
    const isHost = Boolean(roomContext.participant.isHost);

    const alertEl = document.getElementById('room-alert-container');
    const wsBadgeEl = document.getElementById('ws-status-badge');
    const roomBadgeEl = document.getElementById('room-status-badge');
    const endedOverlayEl = document.getElementById('room-ended-overlay');
    const endedMessageEl = document.getElementById('room-ended-message');

    const copyBtn = document.getElementById('copy-share-link-btn');
    const shareInput = document.getElementById('share-url-input');
    const approvalSwitch = document.getElementById('setting-requires-approval');
    const toggleChatBtn = document.getElementById('toggle-chat-btn');
    const endRoomBtn = document.getElementById('end-room-btn');
    const leaveRoomBtn = document.getElementById('leave-room-btn');

    let chatEnabled = Boolean(roomContext.room.chatEnabled);

    function showAlert(message) {
        if (!alertEl) {
            return;
        }
        alertEl.textContent = message;
        alertEl.classList.remove('d-none');
        setTimeout(() => alertEl.classList.add('d-none'), 5000);
    }

    function updateChatToggleUi(enabled) {
        chatEnabled = Boolean(enabled);
        if (!toggleChatBtn) {
            return;
        }
        toggleChatBtn.textContent = chatEnabled ? 'Disable Chat' : 'Enable Chat';
        toggleChatBtn.className = chatEnabled
            ? 'btn btn-sm btn-outline-warning'
            : 'btn btn-sm btn-outline-success';
    }

    const playback = initPlayback(roomContext, showAlert);
    const chat = initChat(roomContext);
    const participants = initRoomParticipants(roomContext, showAlert);

    function lockSessionEnded(message) {
        playback?.lockEnded();
        chat?.lockEnded();
        if (roomBadgeEl) {
            roomBadgeEl.textContent = 'Ended';
            roomBadgeEl.className = 'badge bg-danger';
        }
        if (endedMessageEl && message) {
            endedMessageEl.textContent = message;
        }
        if (endedOverlayEl) {
            endedOverlayEl.classList.remove('d-none');
            endedOverlayEl.classList.add('d-flex');
        }
    }

    const socket = connectRoomChannels({
        slug,
        isHost,
        onStatusChange(state) {
            if (!wsBadgeEl) {
                return;
            }
            if (state === 'connected') {
                wsBadgeEl.textContent = 'Live';
                wsBadgeEl.className = 'badge bg-success';
            } else {
                wsBadgeEl.textContent = 'Reconnecting...';
                wsBadgeEl.className = 'badge bg-warning text-dark';
            }
        },
        onReconnect() {
            playback?.resyncFromServer();
            chat?.reload();
            participants?.reload();
        },
        handlers: {
            onPlaybackUpdated(event) {
                if (roomBadgeEl && event.status === 'playing') {
                    roomBadgeEl.textContent = 'Active';
                    roomBadgeEl.className = 'badge bg-success';
                }
                playback?.handlePlaybackUpdated(event);
            },
            onMessageSent(event) {
                chat?.handleMessageSent(event);
            },
            onMessageDeleted(event) {
                chat?.handleMessageDeleted(event);
            },
            onParticipantJoined(event) {
                participants?.handleParticipantJoined(event);
            },
            onHostPendingRequest(event) {
                participants?.handleParticipantJoined(event);
                showAlert(`${event.display_name} requested to join the room.`);
            },
            onParticipantLeft(event) {
                participants?.handleParticipantLeft(event);
            },
            onParticipantMuted(event) {
                participants?.handleParticipantMuted(event);
                chat?.handleParticipantMuted(event);
            },
            onChatStatusUpdated(event) {
                updateChatToggleUi(event.chat_enabled);
                chat?.handleChatStatusUpdated(event);
            },
            onRoomEnded(event) {
                socket.disconnect();
                lockSessionEnded(event.message);
            },
        },
    });

    copyBtn?.addEventListener('click', async () => {
        if (!shareInput) {
            return;
        }
        try {
            await navigator.clipboard.writeText(shareInput.value);
            copyBtn.textContent = 'Copied!';
            setTimeout(() => {
                copyBtn.textContent = 'Copy Link';
            }, 2000);
        } catch {
            shareInput.select();
        }
    });

    approvalSwitch?.addEventListener('change', async () => {
        try {
            await apiRequest(`/api/rooms/${slug}/settings`, {
                method: 'PATCH',
                body: { requires_approval: approvalSwitch.checked },
            });
        } catch (err) {
            showAlert(err.message);
            approvalSwitch.checked = !approvalSwitch.checked;
        }
    });

    toggleChatBtn?.addEventListener('click', async () => {
        const endpoint = chatEnabled ? 'disable' : 'enable';
        try {
            const res = await apiRequest(`/api/rooms/${slug}/chat/${endpoint}`, { method: 'POST' });
            updateChatToggleUi(res.data.chat_enabled);
        } catch (err) {
            showAlert(err.message);
        }
    });

    endRoomBtn?.addEventListener('click', async () => {
        if (!window.confirm('End this movie room for all participants? This cannot be undone.')) {
            return;
        }
        try {
            await apiRequest(`/api/rooms/${slug}/end`, { method: 'POST' });
            socket.disconnect();
            lockSessionEnded('You ended this movie room session.');
        } catch (err) {
            showAlert(err.message);
        }
    });

    leaveRoomBtn?.addEventListener('click', async () => {
        try {
            await apiRequest(`/api/rooms/${slug}/leave`, { method: 'POST' });
        } finally {
            socket.disconnect();
            window.location.href = '/';
        }
    });
}
