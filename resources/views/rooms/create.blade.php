@extends('layouts.app')

@section('title', 'Create Movie Room')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card movie-card shadow">
            <div class="card-body p-4">
                <h1 class="h4 mb-2">Create a Virtual Movie Room</h1>
                <p class="text-secondary small mb-4">Set up your room, paste a publicly accessible direct video URL, and invite viewers with a unique link.</p>

                <form method="POST" action="{{ route('rooms.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label">Room Name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            placeholder="Friday Night Cinema"
                            required
                            maxlength="120"
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="video_url" class="form-label">Public Video URL</label>
                        <input
                            id="video_url"
                            type="url"
                            name="video_url"
                            value="{{ old('video_url') }}"
                            class="form-control @error('video_url') is-invalid @enderror"
                            placeholder="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4"
                            required
                            maxlength="2048"
                        >
                        <div class="form-text text-secondary">
                            Provide a direct browser-playable HTTP/HTTPS video URL (e.g., <code>.mp4</code> or <code>.webm</code>).
                        </div>
                        @error('video_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input
                            id="requires_approval"
                            type="checkbox"
                            name="requires_approval"
                            value="1"
                            class="form-check-input"
                            @checked(old('requires_approval'))
                        >
                        <label class="form-check-label" for="requires_approval">
                            Require host approval before participants join
                        </label>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input type="hidden" name="chat_enabled" value="0">
                        <input
                            id="chat_enabled"
                            type="checkbox"
                            name="chat_enabled"
                            value="1"
                            class="form-check-input"
                            @checked(old('chat_enabled', true))
                        >
                        <label class="form-check-label" for="chat_enabled">
                            Enable live chat
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Create Movie Room</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
