@extends('layouts.app')

@section('title', $room->name . ' - Join Room')

@section('content')
@php
    $joinContext = [
        'roomSlug' => $room->slug,
        'requiresApproval' => $room->requires_approval,
        'participantId' => $participant?->id,
        'status' => $participant?->status?->value,
    ];
@endphp

<div id="join-room-app" class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="card movie-card shadow">
            <div class="card-body p-4">
                <h1 class="h4 mb-1">{{ $room->name }}</h1>
                <p class="text-secondary small mb-4">
                    @if ($room->requires_approval)
                        Host approval is required to enter this movie room.
                    @else
                        Enter your display name to join the watch party immediately.
                    @endif
                </p>

                <div id="join-error-alert" class="alert alert-danger d-none" role="alert"></div>

                <div id="join-form-section" class="{{ ($isPending || $isRejected) ? 'd-none' : '' }}">
                    <form id="join-room-form">
                        <div class="mb-3">
                            <label for="display_name" class="form-label">Your Display Name</label>
                            <input
                                id="display_name"
                                type="text"
                                name="display_name"
                                class="form-control"
                                placeholder="Alex"
                                minlength="2"
                                maxlength="60"
                                required
                                autofocus
                            >
                        </div>
                        <button id="join-submit-btn" type="submit" class="btn btn-primary w-100">
                            {{ $room->requires_approval ? 'Request Access' : 'Join Movie Room' }}
                        </button>
                    </form>
                </div>

                <div id="waiting-approval-section" class="text-center py-3 {{ $isPending ? '' : 'd-none' }}">
                    <div class="spinner-border text-info mb-3" role="status">
                        <span class="visually-hidden">Waiting...</span>
                    </div>
                    <h2 class="h5">Waiting for Host Approval</h2>
                    <p class="text-secondary small mb-3">
                        Your request has been sent. This page will open automatically once the host approves you.
                    </p>
                    <button id="cancel-request-btn" type="button" class="btn btn-outline-secondary btn-sm">
                        Cancel Request
                    </button>
                </div>

                <div id="rejected-section" class="text-center py-3 {{ $isRejected ? '' : 'd-none' }}">
                    <div class="alert alert-warning mb-3">
                        Your request to join this room was declined by the host.
                    </div>
                    <a href="{{ route('home') }}" class="btn btn-outline-light btn-sm">Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script id="join-context" type="application/json">@json($joinContext)</script>
@endsection
