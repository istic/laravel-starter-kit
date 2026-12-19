@extends('layouts.guest')

@section('title', 'Forgot password')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-3">Forgot your password?</h1>
            <p class="text-body-secondary">
                Enter your email address and we'll send you a link to choose a new password.
            </p>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                        class="form-control @error('email') is-invalid @enderror">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    <a href="{{ route('login') }}" class="small">Back to log in</a>
                    <button type="submit" class="btn btn-primary">Email reset link</button>
                </div>
            </form>
        </div>
    </div>
@endsection
