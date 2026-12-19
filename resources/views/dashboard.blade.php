@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body">
            You're signed in as <strong>{{ auth()->user()->name }}</strong>.
        </div>
    </div>
@endsection
