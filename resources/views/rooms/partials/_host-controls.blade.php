<div class="card movie-card shadow">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <span class="fw-semibold small text-uppercase text-secondary">Host Playback Controls</span>
            <div class="btn-group btn-group-sm" role="group">
                <button id="host-play-btn" type="button" class="btn btn-success">Play</button>
                <button id="host-pause-btn" type="button" class="btn btn-warning">Pause</button>
                <button id="host-stop-btn" type="button" class="btn btn-danger">Stop</button>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <label for="host-seek-range" class="small text-secondary mb-0">Seek</label>
            <input
                id="host-seek-range"
                type="range"
                class="form-range flex-grow-1"
                min="0"
                max="100"
                step="1"
                value="0"
            >
            <span id="host-duration-label" class="small text-secondary text-nowrap">00:00 / 00:00</span>
        </div>
    </div>
</div>
