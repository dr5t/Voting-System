@extends('layouts.app')

@section('title', 'Sign In — CampusVote')

@section('content')
<div class="auth-wrap">
    <div class="card">
        <div class="auth-logo-wrap">
            <img src="{{ asset('images/campusvote-logo.webp') }}" alt="CampusVote mascot logo" class="auth-logo">
        </div>
        <h1>Sign In</h1>
        <p class="muted">Use your approved CampusVote voter or administrator credentials.</p>

        <form method="POST" action="{{ route('login.submit') }}" data-loading-submit>
            @csrf

            <div class="form-group">
                <label for="email">Institutional Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>

            <div class="form-group">
                <label class="checkbox-item">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me signed in on this device</span>
                </label>
            </div>

            <button type="submit" class="btn btn-lime" style="width: 100%;">Sign In</button>
        </form>

        @if(config('campusvote.allow_registration'))
            <p class="muted" style="margin: 1rem 0 0; text-align: center;">
                Need a student voter account?
                <a href="{{ route('register') }}" style="font-weight: 800;">Register here</a>
            </p>
        @endif
    </div>
</div>
@endsection
