@extends('layouts.app')

@section('title', $title ?? 'Room Unavailable')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-6">
        <div class="card movie-card shadow text-center p-4">
            <div class="card-body">
                <span class="badge bg-danger mb-3">HTTP {{ $statusCode ?? 400 }}</span>
                <h1 class="h4 mb-3">{{ $title ?? 'Action Unavailable' }}</h1>
                <p class="text-secondary mb-4">{{ $message }}</p>
                <a href="{{ route('home') }}" class="btn btn-primary">Return Home</a>
            </div>
        </div>
    </div>
</div>
@endsection
