<div>
    @if ($participant->isHost())
        <div id="pending-requests-wrapper" class="mb-3 d-none">
            <h3 class="h6 text-warning mb-2">Pending Requests</h3>
            <div id="pending-participants-list"></div>
            <hr class="border-secondary">
        </div>
    @endif

    <h3 class="h6 text-secondary mb-2">In Room</h3>
    <div id="approved-participants-list"></div>
</div>
