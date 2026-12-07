@extends('layouts.app')

@section('title', 'CampusVote — College Election & Voting System')

@section('content')
<section class="hero-card">
    <div class="flex-between">
        <div style="max-width: 650px;">
            <span class="badge badge-open" style="margin-bottom: 0.75rem;">College Election Portal</span>
            <h1>Fair, Simple Campus Elections</h1>
            <p class="muted" style="font-size: 1rem; color: var(--ink);">
                CampusVote helps student bodies run transparent campus polls with verified voter eligibility,
                single-vote enforcement, and separated ballot storage.
            </p>
            <div class="actions-row" style="margin-top: 1.15rem;">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('voter.dashboard') }}" class="btn btn-lime">
                        Go to {{ auth()->user()->isAdmin() ? 'Admin Dashboard' : 'My Elections' }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-lime">Sign In to Vote</a>
                    @if(config('campusvote.allow_registration'))
                        <a href="{{ route('register') }}" class="btn btn-yellow">Register Student Account</a>
                    @endif
                @endauth
            </div>
        </div>
        <div class="hero-visual">
            <img src="{{ asset('images/campusvote-logo.webp') }}" alt="CampusVote friendly ballot box mascot logo" class="hero-mascot">
            <div class="card card-yellow" style="margin-bottom: 0; width: 100%;">
                <div class="muted" style="color: var(--ink); font-weight: 700;">Published Polls</div>
                <div class="stat-value">{{ $elections->count() }}</div>
                <div class="muted" style="color: var(--ink); margin-top: 0.25rem;">
                    Open now: {{ $elections->filter(fn ($e) => $e->effectiveStatus() === 'open')->count() }}
                </div>
            </div>
        </div>
    </div>
</section>

<section class="card">
    <div class="flex-between" style="margin-bottom: 0.85rem;">
        <h2 style="margin: 0;">Campus Elections</h2>
        <span class="muted">Sign in to check your eligibility and cast your ballot.</span>
    </div>

    @if($elections->isEmpty())
        <p class="muted" style="margin: 0;">No campus elections are published right now. Check back soon or sign in.</p>
    @else
        <div class="grid-2">
            @foreach($elections as $election)
                @php($status = $election->effectiveStatus())
                <div class="card card-cream" style="margin-bottom: 0;">
                    <div class="flex-between" style="margin-bottom: 0.5rem;">
                        @include('partials.status-badge', ['status' => $status])
                        <span class="muted">{{ $election->candidates_count }} candidate(s)</span>
                    </div>
                    <h3>{{ $election->title }}</h3>
                    <p class="muted" style="margin: 0 0 0.65rem;">{{ $election->description }}</p>
                    <div class="muted" style="font-size: 0.84rem;">
                        <strong>Starts:</strong> {{ \App\Models\Election::formatIst($election->starts_at) }}<br>
                        <strong>Ends:</strong> {{ \App\Models\Election::formatIst($election->ends_at) }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
