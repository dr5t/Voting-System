@extends('layouts.app')

@section('title', 'Register Voter Account — CampusVote')

@section('content')
<div class="auth-wrap">
    <div class="card">
        <div class="auth-logo-wrap">
            <img src="{{ asset('images/campusvote-logo.webp') }}" alt="CampusVote mascot logo" class="auth-logo">
        </div>
        <h1>Voter Registration</h1>
        <p class="muted">
            New accounts remain pending until an election administrator reviews and approves them.
        </p>

        <form method="POST" action="{{ route('register.submit') }}" data-loading-submit>
            @csrf

            <div class="form-group">
                <label for="name">Full Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255">
            </div>

            <div class="form-group">
                <label for="student_id">Student ID (Optional)</label>
                <input id="student_id" type="text" name="student_id" value="{{ old('student_id') }}" maxlength="50">
            </div>

            <div class="form-group">
                <label for="email">Institutional Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255">
            </div>

            <div class="form-group">
                <label for="password">Password (4 to 10 characters)</label>
                <input id="password" type="password" name="password" minlength="4" maxlength="10" required autocomplete="new-password">
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="4" maxlength="10" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-lime" style="width: 100%;">Submit Registration</button>
        </form>

        <p class="muted" style="margin: 1rem 0 0; text-align: center;">
            Already approved?
            <a href="{{ route('login') }}" style="font-weight: 800;">Sign in</a>
        </p>
    </div>
</div>
@endsection
