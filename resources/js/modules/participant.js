import { apiRequest } from './api';
import { subscribeParticipantChannel } from './websocket';

export function initJoinPage(joinContext) {
    const formSection = document.getElementById('join-form-section');
    const waitingSection = document.getElementById('waiting-approval-section');
    const rejectedSection = document.getElementById('rejected-section');
    const errorAlert = document.getElementById('join-error-alert');
    const form = document.getElementById('join-room-form');
    const nameInput = document.getElementById('display_name');
    const cancelBtn = document.getElementById('cancel-request-btn');

    let unsubscribe = null;

    function watchDecision(participantId) {
        if (unsubscribe) {
            unsubscribe();
        }
        unsubscribe = subscribeParticipantChannel(participantId, (event) => {
            if (event.status === 'approved') {
                window.location.reload();
            } else if (event.status === 'rejected') {
                waitingSection?.classList.add('d-none');
                rejectedSection?.classList.remove('d-none');
            }
        });
    }

    if (joinContext.status === 'pending' && joinContext.participantId) {
        watchDecision(joinContext.participantId);
    }

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorAlert?.classList.add('d-none');

        const displayName = nameInput?.value?.trim() || '';
        const endpoint = joinContext.requiresApproval ? 'request-access' : 'join';

        try {
            const res = await apiRequest(`/api/rooms/${joinContext.roomSlug}/${endpoint}`, {
                method: 'POST',
                body: { display_name: displayName },
            });

            if (res.data.status === 'approved') {
                window.location.reload();
                return;
            }

            if (res.data.status === 'pending') {
                formSection?.classList.add('d-none');
                waitingSection?.classList.remove('d-none');
                watchDecision(res.data.id);
            }
        } catch (err) {
            if (errorAlert) {
                errorAlert.textContent = err.message;
                errorAlert.classList.remove('d-none');
            }
        }
    });

    cancelBtn?.addEventListener('click', async () => {
        try {
            await apiRequest(`/api/rooms/${joinContext.roomSlug}/leave`, { method: 'POST' });
        } finally {
            window.location.reload();
        }
    });
}

export function initRoomParticipants(roomContext, onAlert) {
    const approvedListEl = document.getElementById('approved-participants-list');
    const pendingListEl = document.getElementById('pending-participants-list');
    const pendingWrapperEl = document.getElementById('pending-requests-wrapper');
    const countEl = document.getElementById('participant-count');

    const slug = roomContext.room.slug;
    const isHost = Boolean(roomContext.participant.isHost);
    const participantsMap = new Map();

    function render() {
        if (!approvedListEl) {
            return;
        }

        const approved = [];
        const pending = [];

        participantsMap.forEach((p) => {
            if (p.status === 'pending') {
                pending.push(p);
            } else if (p.status === 'approved') {
                approved.push(p);
            }
        });

        if (countEl) {
            countEl.textContent = String(approved.length);
        }

        approvedListEl.replaceChildren(...approved.map(buildApprovedRow));

        if (isHost && pendingListEl && pendingWrapperEl) {
            pendingWrapperEl.classList.toggle('d-none', pending.length === 0);
            pendingListEl.replaceChildren(...pending.map(buildPendingRow));
        }
    }

    function buildApprovedRow(p) {
        const row = document.createElement('div');
        row.className = 'participant-item d-flex justify-content-between align-items-center gap-2';

        const info = document.createElement('div');
        const name = document.createElement('span');
        name.className = 'small fw-semibold';
        name.textContent = p.display_name;
        info.appendChild(name);

        if (p.role === 'host') {
            const badge = document.createElement('span');
            badge.className = 'badge bg-warning text-dark ms-2';
            badge.textContent = 'Host';
            info.appendChild(badge);
        }

        if (p.is_muted) {
            const muteBadge = document.createElement('span');
            muteBadge.className = 'badge bg-danger ms-2';
            muteBadge.textContent = 'Muted';
            info.appendChild(muteBadge);
        }

        row.appendChild(info);

        if (isHost && p.role !== 'host') {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = p.is_muted ? 'btn btn-outline-success btn-sm' : 'btn btn-outline-warning btn-sm';
            btn.textContent = p.is_muted ? 'Unmute' : 'Mute';
            btn.addEventListener('click', () => handleAction(p.id, p.is_muted ? 'unmute' : 'mute'));
            row.appendChild(btn);
        }

        return row;
    }

    function buildPendingRow(p) {
        const row = document.createElement('div');
        row.className = 'participant-item d-flex justify-content-between align-items-center gap-2';

        const name = document.createElement('span');
        name.className = 'small fw-semibold';
        name.textContent = p.display_name;
        row.appendChild(name);

        const actions = document.createElement('div');
        actions.className = 'btn-group btn-group-sm';

        const approveBtn = document.createElement('button');
        approveBtn.type = 'button';
        approveBtn.className = 'btn btn-success';
        approveBtn.textContent = 'Approve';
        approveBtn.addEventListener('click', () => handleAction(p.id, 'approve'));

        const rejectBtn = document.createElement('button');
        rejectBtn.type = 'button';
        rejectBtn.className = 'btn btn-outline-danger';
        rejectBtn.textContent = 'Reject';
        rejectBtn.addEventListener('click', () => handleAction(p.id, 'reject'));

        actions.appendChild(approveBtn);
        actions.appendChild(rejectBtn);
        row.appendChild(actions);

        return row;
    }

    async function handleAction(participantId, action) {
        try {
            const res = await apiRequest(`/api/rooms/${slug}/participants/${participantId}/${action}`, {
                method: 'POST',
            });
            if (action === 'reject') {
                participantsMap.delete(participantId);
            } else if (res.data) {
                participantsMap.set(res.data.id, res.data);
            }
            render();
        } catch (err) {
            onAlert?.(err.message);
        }
    }

    async function loadParticipants() {
        try {
            const res = await apiRequest(`/api/rooms/${slug}/participants`);
            participantsMap.clear();
            (res.data || []).forEach((p) => participantsMap.set(p.id, p));
            render();
        } catch (err) {
            onAlert?.(err.message);
        }
    }

    loadParticipants();

    return {
        reload: loadParticipants,
        handleParticipantJoined: (p) => {
            if (p.status === 'rejected') {
                participantsMap.delete(p.id);
            } else {
                participantsMap.set(p.id, p);
            }
            render();
        },
        handleParticipantLeft: (event) => {
            participantsMap.delete(event.participant_id);
            render();
        },
        handleParticipantMuted: (event) => {
            const existing = participantsMap.get(event.participant_id);
            if (existing) {
                existing.is_muted = Boolean(event.is_muted);
                participantsMap.set(event.participant_id, existing);
                render();
            }
        },
    };
}
