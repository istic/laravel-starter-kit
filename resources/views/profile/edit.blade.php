@extends('layouts.app')

@use('Laravel\Fortify\Features')

@section('title', 'Profile')
@section('header', 'Profile')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            @if (Features::enabled(Features::updateProfileInformation()))
                @include('profile.partials.update-profile-information')
            @endif

            @if (Features::enabled(Features::updatePasswords()))
                @include('profile.partials.update-password')
            @endif

            @includeWhen(Features::enabled(Features::passkeys()), 'profile.partials.passkeys')
        </div>
    </div>
@endsection
