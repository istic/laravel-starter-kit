@extends('layouts.guest')

@section('width', 'col-md-10 col-lg-7')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4 p-md-5 text-center">
            <h1 class="h2 mb-3">Welcome</h1>
            <p class="text-body-secondary mb-4">
                Built on the istic Laravel starter kit.
            </p>

            @if (Route::has('login'))
                <div class="d-flex gap-2 justify-content-center">
                    @auth
                        @if (Route::has('dashboard'))
                            <a href="{{ route('dashboard') }}" class="btn btn-primary">Dashboard</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">Log in</a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn btn-outline-secondary">Register</a>
                        @endif
                    @endauth
                </div>
            @endif
        </div>
    </div>
@endsection
