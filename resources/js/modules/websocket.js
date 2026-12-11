/**
 * Subscribes to Laravel Reverb channels via Laravel Echo and tracks reconnection state.
 */
export function connectRoomChannels({ slug, isHost, handlers, onStatusChange, onReconnect }) {
    const echo = window.Echo;
    let hasConnectedOnce = false;

    const connection = echo.connector?.pusher?.connection;
    if (connection) {
        connection.bind('state_change', (states) => {
            if (onStatusChange) {
                onStatusChange(states.current);
            }

            if (states.current === 'connected') {
                if (hasConnectedOnce && onReconnect) {
                    onReconnect();
                }
                hasConnectedOnce = true;
            }
        });

        if (connection.state === 'connected') {
            hasConnectedOnce = true;
            if (onStatusChange) {
                onStatusChange('connected');
            }
        }
    }

    echo
        .join(`room.${slug}`)
        .here((members) => handlers.onHere?.(members))
        .joining((member) => handlers.onJoining?.(member))
        .leaving((member) => handlers.onLeaving?.(member))
        .listen('.PlaybackUpdated', (event) => handlers.onPlaybackUpdated?.(event))
        .listen('.MessageSent', (event) => handlers.onMessageSent?.(event))
        .listen('.MessageDeleted', (event) => handlers.onMessageDeleted?.(event))
        .listen('.ParticipantJoined', (event) => handlers.onParticipantJoined?.(event))
        .listen('.ParticipantLeft', (event) => handlers.onParticipantLeft?.(event))
        .listen('.ParticipantMuted', (event) => handlers.onParticipantMuted?.(event))
        .listen('.ChatStatusUpdated', (event) => handlers.onChatStatusUpdated?.(event))
        .listen('.RoomEnded', (event) => handlers.onRoomEnded?.(event));

    let hostChannel = null;
    if (isHost) {
        hostChannel = echo
            .private(`room.${slug}.host`)
            .listen('.ParticipantJoined', (event) => handlers.onHostPendingRequest?.(event));
    }

    return {
        disconnect() {
            echo.leave(`room.${slug}`);
            if (hostChannel) {
                echo.leave(`room.${slug}.host`);
            }
        },
    };
}

export function subscribeParticipantChannel(participantId, onDecision) {
    const channelName = `participant.${participantId}`;
    window.Echo.private(channelName).listen('.ParticipantJoined', onDecision);

    return () => {
        window.Echo.leave(channelName);
    };
}
