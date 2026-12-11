@extends('layouts.app')

@section('title', $room->name . ' - Movie Room')

@section('content')
<div id="movie-room-app">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="h4 mb-0">{{ $room->name }}</h1>
                <span id="room-status-badge" class="badge {{ $room->status->value === 'active' ? 'bg-success' : 'bg-secondary' }}">
                    {{ ucfirst($room->status->value) }}
                </span>
                <span id="ws-status-badge" class="badge bg-secondary">Connecting...</span>
            </div>
            <div class="small text-secondary mt-1">
                Joined as <strong>{{ $participant->display_name }}</strong>
                @if ($participant->isHost())
                    <span class="badge bg-warning text-dark ms-1">Host</span>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="max-width: 320px;">
                <input
                    id="share-url-input"
                    type="text"
                    class="form-control bg-dark text-light border-secondary"
                    value="{{ route('rooms.show', ['slug' => $room->slug]) }}"
                    readonly
                >
                <button id="copy-share-link-btn" type="button" class="btn btn-outline-info">Copy Link</button>
            </div>

            @if ($participant->isHost())
                <div class="form-check form-switch ms-2 mb-0">
                    <input
                        id="setting-requires-approval"
                        type="checkbox"
                        class="form-check-input"
                        @checked($room->requires_approval)
                    >
                    <label class="form-check-label small" for="setting-requires-approval">Approval</label>
                </div>

                <button id="toggle-chat-btn" type="button" class="btn btn-sm {{ $room->chat_enabled ? 'btn-outline-warning' : 'btn-outline-success' }}">
                    {{ $room->chat_enabled ? 'Disable Chat' : 'Enable Chat' }}
                </button>

                <button id="end-room-btn" type="button" class="btn btn-sm btn-danger">
                    End Session
                </button>
            @else
                <button id="leave-room-btn" type="button" class="btn btn-sm btn-outline-danger">
                    Leave Room
                </button>
            @endif
        </div>
    </div>

    <div id="room-alert-container" class="alert alert-warning d-none" role="alert"></div>

    <div class="row g-3">
        <div class="col-lg-8">
            @include('rooms.partials._video-player')

            @if ($participant->isHost())
                @include('rooms.partials._host-controls')
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card movie-card shadow h-100">
                <div class="card-header border-secondary">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button
                                class="nav-link active"
                                id="chat-tab-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#chat-tab-pane"
                                type="button"
                                role="tab"
                            >
                                Chat
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button
                                class="nav-link"
                                id="participants-tab-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#participants-tab-pane"
                                type="button"
                                role="tab"
                            >
                                Participants (<span id="participant-count">0</span>)
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="card-body tab-content d-flex flex-column">
                    <div class="tab-pane fade show active flex-grow-1" id="chat-tab-pane" role="tabpanel">
                        @include('rooms.partials._chat-panel')
                    </div>
                    <div class="tab-pane fade" id="participants-tab-pane" role="tabpanel">
                        @include('rooms.partials._participants-panel')
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="room-ended-overlay" class="position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 d-none align-items-center justify-content-center" style="z-index: 1055;">
        <div class="card movie-card shadow-lg text-center p-4" style="max-width: 440px;">
            <div class="card-body">
                <h2 class="h4 text-danger mb-2">Session Ended</h2>
                <p id="room-ended-message" class="text-secondary mb-4">
                    The host has ended this movie room session.
                </p>
                <a href="{{ route('home') }}" class="btn btn-primary">Leave Theater</a>
            </div>
        </div>
    </div>
</div>

<script id="room-context" type="application/json">@json($roomContext)</script>
@endsection
