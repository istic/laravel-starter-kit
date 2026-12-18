@extends('layouts.guest')

@section('title', 'Log in')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-4">Log in</h1>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if (Route::has('passkey.login'))
                <div data-passkey-login-section class="mb-4">
                    <button type="button" data-passkey-login class="btn btn-outline-primary w-100">Sign in with a passkey</button>
                    <div data-passkey-error class="text-danger small mt-2" role="alert" hidden></div>
                    <div class="text-center text-body-secondary small mt-3">or use your password</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username webauthn"
                        class="form-control @error('email') is-invalid @enderror">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                        class="form-control @error('password') is-invalid @enderror">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3 form-check">
                    <input id="remember" type="checkbox" name="remember" class="form-check-input">
                    <label for="remember" class="form-check-label">Remember me</label>
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="small">Forgot your password?</a>
                    @endif

                    <button type="submit" class="btn btn-primary">Log in</button>
                </div>
            </form>
        </div>
    </div>

    @if (Route::has('register'))
        <p class="text-center mt-3 small">
            No account? <a href="{{ route('register') }}">Register</a>
        </p>
    @endif
@endsection
