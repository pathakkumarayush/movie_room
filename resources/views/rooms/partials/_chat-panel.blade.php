<div class="d-flex flex-column h-100">
    <div id="chat-status-banner" class="alert alert-secondary py-2 px-3 small mb-2 {{ $room->chat_enabled && ! $participant->is_muted ? 'd-none' : '' }}">
        @if (! $room->chat_enabled)
            Chat is currently disabled by the host.
        @elseif ($participant->is_muted)
            You are muted by the host and cannot send messages.
        @endif
    </div>

    <div id="chat-messages-list" class="chat-messages-box mb-3"></div>

    <form id="chat-form" class="mt-auto">
        <div class="input-group">
            <input
                id="chat-message-input"
                type="text"
                class="form-control"
                placeholder="Type a message..."
                maxlength="500"
                autocomplete="off"
                @disabled(! $room->chat_enabled || $participant->is_muted)
            >
            <button
                id="chat-send-btn"
                type="submit"
                class="btn btn-primary"
                @disabled(! $room->chat_enabled || $participant->is_muted)
            >
                Send
            </button>
        </div>
        <div class="d-flex justify-content-between small text-secondary mt-1">
            <span id="chat-error-text" class="text-danger"></span>
            <span id="chat-char-count">0 / 500</span>
        </div>
    </form>
</div>
