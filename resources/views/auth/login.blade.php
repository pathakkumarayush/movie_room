@extends('layouts.app')

@section('title', 'Host Login - Movie Room')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card movie-card shadow">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Host Login</h1>
                <p class="text-secondary small mb-4">Sign in to create and host a synchronized movie room.</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            required
                            autofocus
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-3">
                        <input
                            id="remember"
                            type="checkbox"
                            name="remember"
                            value="1"
                            class="form-check-input"
                            @checked(old('remember'))
                        >
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Sign In</button>
                </form>

                <hr class="border-secondary my-4">
                <p class="text-center small mb-0">
                    Need a host account?
                    <a href="{{ route('register') }}" class="link-info">Register here</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
