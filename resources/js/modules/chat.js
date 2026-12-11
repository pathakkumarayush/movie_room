import { apiRequest } from './api';

function formatTime(isoString) {
    if (!isoString) {
        return '';
    }
    const date = new Date(isoString);
    return Number.isNaN(date.getTime())
        ? ''
        : date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

/**
 * Live chat module using safe DOM node creation (`textContent` only) to prevent XSS.
 */
export function initChat(roomContext) {
    const listEl = document.getElementById('chat-messages-list');
    const formEl = document.getElementById('chat-form');
    const inputEl = document.getElementById('chat-message-input');
    const sendBtn = document.getElementById('chat-send-btn');
    const bannerEl = document.getElementById('chat-status-banner');
    const errorEl = document.getElementById('chat-error-text');
    const charCountEl = document.getElementById('chat-char-count');

    const slug = roomContext.room.slug;
    const isHost = Boolean(roomContext.participant.isHost);
    const currentParticipantId = Number(roomContext.participant.id);

    let chatEnabled = Boolean(roomContext.room.chatEnabled);
    let isMuted = Boolean(roomContext.participant.isMuted);
    let isEnded = false;

    function updateInputAvailability() {
        const disabled = isEnded || !chatEnabled || isMuted;
        if (inputEl) {
            inputEl.disabled = disabled;
        }
        if (sendBtn) {
            sendBtn.disabled = disabled;
        }

        if (!bannerEl) {
            return;
        }

        if (isEnded) {
            bannerEl.textContent = 'Session has ended. Chat is locked.';
            bannerEl.classList.remove('d-none');
        } else if (!chatEnabled) {
            bannerEl.textContent = 'Chat is currently disabled by the host.';
            bannerEl.classList.remove('d-none');
        } else if (isMuted) {
            bannerEl.textContent = 'You are muted by the host and cannot send messages.';
            bannerEl.classList.remove('d-none');
        } else {
            bannerEl.textContent = '';
            bannerEl.classList.add('d-none');
        }
    }

    function createMessageElement(msg) {
        const wrapper = document.createElement('div');
        wrapper.className = 'chat-message-item';
        wrapper.dataset.messageId = String(msg.id);

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-center mb-1';

        const leftMeta = document.createElement('div');
        leftMeta.className = 'd-flex align-items-center gap-2';

        const senderSpan = document.createElement('strong');
        senderSpan.className = 'small text-info';
        senderSpan.textContent = msg.sender_name;
        leftMeta.appendChild(senderSpan);

        if (msg.sender_role === 'host') {
            const hostBadge = document.createElement('span');
            hostBadge.className = 'badge bg-warning text-dark';
            hostBadge.textContent = 'Host';
            leftMeta.appendChild(hostBadge);
        }

        const timeSpan = document.createElement('span');
        timeSpan.className = 'text-secondary small';
        timeSpan.textContent = formatTime(msg.created_at);
        leftMeta.appendChild(timeSpan);

        header.appendChild(leftMeta);

        if (isHost && !isEnded) {
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-link btn-sm text-danger p-0 text-decoration-none';
            delBtn.textContent = 'Delete';
            delBtn.addEventListener('click', () => deleteMessage(msg.id));
            header.appendChild(delBtn);
        }

        const bodyEl = document.createElement('div');
        bodyEl.className = 'small text-light text-break';
        bodyEl.textContent = msg.body;

        wrapper.appendChild(header);
        wrapper.appendChild(bodyEl);

        return wrapper;
    }

    function appendMessage(msg) {
        if (!listEl) {
            return;
        }
        if (listEl.querySelector(`[data-message-id="${msg.id}"]`)) {
            return;
        }
        listEl.appendChild(createMessageElement(msg));
        listEl.scrollTop = listEl.scrollHeight;
    }

    function removeMessage(messageId) {
        const node = listEl?.querySelector(`[data-message-id="${messageId}"]`);
        if (node) {
            node.remove();
        }
    }

    async function loadMessages() {
        if (isEnded) {
            return;
        }
        try {
            const res = await apiRequest(`/api/rooms/${slug}/messages`);
            if (listEl) {
                listEl.replaceChildren();
            }
            (res.data || []).forEach(appendMessage);
        } catch (err) {
            if (errorEl) {
                errorEl.textContent = err.message;
            }
        }
    }

    async function deleteMessage(messageId) {
        try {
            await apiRequest(`/api/rooms/${slug}/messages/${messageId}`, { method: 'DELETE' });
            removeMessage(messageId);
        } catch (err) {
            if (errorEl) {
                errorEl.textContent = err.message;
            }
        }
    }

    inputEl?.addEventListener('input', () => {
        if (charCountEl) {
            charCountEl.textContent = `${inputEl.value.length} / 500`;
        }
        if (errorEl) {
            errorEl.textContent = '';
        }
    });

    formEl?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!inputEl || isEnded) {
            return;
        }

        const body = inputEl.value.trim();
        if (!body) {
            return;
        }

        if (errorEl) {
            errorEl.textContent = '';
        }

        try {
            const res = await apiRequest(`/api/rooms/${slug}/messages`, {
                method: 'POST',
                body: { body },
            });
            inputEl.value = '';
            if (charCountEl) {
                charCountEl.textContent = '0 / 500';
            }
            appendMessage(res.data);
        } catch (err) {
            if (errorEl) {
                errorEl.textContent = err.message;
            }
        }
    });

    updateInputAvailability();
    loadMessages();

    return {
        handleMessageSent: appendMessage,
        handleMessageDeleted: (event) => removeMessage(event.message_id),
        handleChatStatusUpdated: (event) => {
            chatEnabled = Boolean(event.chat_enabled);
            updateInputAvailability();
        },
        handleParticipantMuted: (event) => {
            if (Number(event.participant_id) === currentParticipantId) {
                isMuted = Boolean(event.is_muted);
                updateInputAvailability();
            }
        },
        reload: loadMessages,
        lockEnded() {
            isEnded = true;
            if (listEl) {
                listEl.replaceChildren();
            }
            updateInputAvailability();
        },
    };
}
