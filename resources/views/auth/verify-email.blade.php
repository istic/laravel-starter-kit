@extends('layouts.guest')

@section('title', 'Verify your email')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-3">Verify your email</h1>
            <p class="text-body-secondary">
                Thanks for signing up. Please confirm your email address with the link we just sent you.
                If it hasn't arrived, we can send another.
            </p>

            @if (session('status') === 'verification-link-sent')
                <div class="alert alert-success">A new verification link has been sent to your email address.</div>
            @endif

            <div class="d-flex align-items-center justify-content-between">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Resend verification email</button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-link">Log out</button>
                </form>
            </div>
        </div>
    </div>
@endsection
