import './bootstrap';
import { initJoinPage, initRoomParticipants } from './modules/participant';
import { initRoom } from './modules/room';

document.addEventListener('DOMContentLoaded', () => {
    const joinContextEl = document.getElementById('join-context');
    if (joinContextEl) {
        const joinContext = JSON.parse(joinContextEl.textContent);
        initJoinPage(joinContext);
        return;
    }

    const roomContextEl = document.getElementById('room-context');
    if (roomContextEl) {
        const roomContext = JSON.parse(roomContextEl.textContent);
        initRoom(roomContext, initRoomParticipants);
    }
});
