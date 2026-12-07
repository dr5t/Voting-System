@extends('layouts.app')

@section('title', $election->title . ' — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <div>
        <div class="actions-row">
            <h1 style="margin: 0;">{{ $election->title }}</h1>
            @include('partials.status-badge', ['status' => $effectiveStatus])
            <span class="badge {{ $voterStatus['badge'] }}">{{ $voterStatus['label'] }}</span>
        </div>
        <p class="muted" style="margin: 0.4rem 0 0;">
            {{ \App\Models\Election::formatIst($election->starts_at) }} to {{ \App\Models\Election::formatIst($election->ends_at) }}
        </p>
    </div>
    <div class="actions-row">
        @if($canViewResults)
            <a href="{{ route('voter.elections.results', $election) }}" class="btn btn-yellow">Results Page</a>
        @endif
        <a href="{{ route('voter.dashboard') }}" class="btn btn-cream">Back to Elections</a>
    </div>
</div>

<div class="card">
    <h2>Purpose &amp; Rules</h2>
    <p style="margin: 0;">{{ $election->description }}</p>
    @if($election->rules)
        <div style="margin-top: 0.85rem; padding-top: 0.85rem; border-top: 2px solid #E2DDD2;">
            <strong>Election Rules &amp; Instructions:</strong>
            <p style="margin: 0.35rem 0 0; white-space: pre-line;">{{ $election->rules }}</p>
        </div>
    @endif
</div>

@if($election->announcements->isNotEmpty())
    <section class="card card-cream" aria-labelledby="election-announcements-heading">
        <h2 id="election-announcements-heading">Election Announcements</h2>
        @foreach($election->announcements as $announcement)
            @php($isRead = $announcement->isReadBy(auth()->user()))
            <div class="announcement-card {{ $isRead ? '' : 'announcement-unread' }}">
                <div class="flex-between" style="margin-bottom: 0.3rem;">
                    <div class="actions-row">
                        <strong>{{ $announcement->title }}</strong>
                        <span class="badge {{ $isRead ? 'badge-closed' : 'badge-lime' }}">{{ $isRead ? 'Read' : 'Unread' }}</span>
                    </div>
                    <span class="muted">{{ \App\Models\Election::formatIst($announcement->published_at ?? $announcement->created_at) }}</span>
                </div>
                <p style="margin: 0 0 0.55rem;">{{ $announcement->body }}</p>
                @if(! $isRead)
                    <form method="POST" action="{{ route('voter.announcements.read', $announcement) }}">
                        @csrf
                        <button type="submit" class="btn btn-cream btn-sm">Mark as Read</button>
                    </form>
                @endif
            </div>
        @endforeach
    </section>
@endif

@if($participation->has_voted)
    <div class="alert alert-success" role="status">
        {{ $voterStatus['message'] }}
        <a href="{{ route('voter.elections.confirmation', $election) }}" style="margin-left: 0.5rem; font-weight: 800;">View Receipt</a>
    </div>
@elseif($effectiveStatus === 'scheduled')
    <div class="alert alert-warning" role="status">
        Voting is not open yet. This election is scheduled to open on {{ \App\Models\Election::formatIst($election->starts_at) }}.
    </div>
@elseif($effectiveStatus === 'closed')
    <div class="alert alert-warning" role="status">
        This election has ended and is no longer accepting ballots.
    </div>
@elseif($voterStatus['can_vote'])
    <div class="card">
        <h2>Official Ballot</h2>
        <p class="muted">Select one candidate, review your choice, and confirm to submit your final ballot.</p>

        @if($election->candidates->isEmpty())
            <p class="muted">No candidates are available in this election.</p>
        @else
            <div class="alert alert-danger" data-ballot-client-error role="alert" hidden></div>

            <form method="POST" action="{{ route('voter.elections.vote', $election) }}" data-ballot-form>
                @csrf

                @foreach($election->candidates as $candidate)
                    <label class="ballot-option">
                        <input
                            type="radio"
                            name="candidate_id"
                            value="{{ $candidate->id }}"
                            data-candidate-name="{{ $candidate->name }}"
                            required
                        >
                        <div style="flex: 1;">
                            <div class="candidate-head">
                                <div class="avatar">
                                    @if($candidate->safePhotoUrl())
                                        <img src="{{ $candidate->safePhotoUrl() }}" alt="{{ $candidate->name }}">
                                    @else
                                        {{ $candidate->initials() }}
                                    @endif
                                </div>
                                <div>
                                    <strong>{{ $candidate->name }}</strong>
                                    @if($candidate->department)
                                        <div class="muted">{{ $candidate->department }}</div>
                                    @endif
                                </div>
                            </div>
                            @if($candidate->manifesto)
                                <p style="margin: 0.55rem 0 0;">{{ $candidate->manifesto }}</p>
                            @endif
                            @if(count($candidate->keyPointsList()) > 0)
                                <ul class="key-points-list">
                                    @foreach($candidate->keyPointsList() as $point)
                                        <li>{{ $point }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </label>
                @endforeach

                <div class="actions-row" style="margin-top: 1rem;">
                    <button type="button" class="btn btn-lime" data-ballot-review>Review &amp; Vote</button>
                    <noscript>
                        <button type="submit" class="btn btn-lime">Submit Final Vote</button>
                    </noscript>
                </div>
            </form>
        @endif
    </div>
@endif

@if(! $voterStatus['can_vote'])
    <div class="card">
        <h2>Candidates ({{ $election->candidates->count() }})</h2>
        @if($election->candidates->isEmpty())
            <p class="muted" style="margin: 0;">No candidates are listed for this election yet.</p>
        @else
            <div class="candidate-grid">
                @foreach($election->candidates as $candidate)
                    <div class="candidate-card">
                        <div class="candidate-head">
                            <div class="avatar">
                                @if($candidate->safePhotoUrl())
                                    <img src="{{ $candidate->safePhotoUrl() }}" alt="{{ $candidate->name }}">
                                @else
                                    {{ $candidate->initials() }}
                                @endif
                            </div>
                            <div>
                                <strong>{{ $candidate->name }}</strong>
                                @if($candidate->department)
                                    <div class="muted">{{ $candidate->department }}</div>
                                @endif
                            </div>
                        </div>
                        @if($candidate->manifesto)
                            <p style="margin: 0.6rem 0 0;">{{ $candidate->manifesto }}</p>
                        @endif
                        @if(count($candidate->keyPointsList()) > 0)
                            <ul class="key-points-list">
                                @foreach($candidate->keyPointsList() as $point)
                                    <li>{{ $point }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endif

@if($canViewResults && $results)
    @include('partials.results', ['results' => $results])
@else
    <div class="card">
        <h2>Results</h2>
        <p class="muted" style="margin: 0;">
            Results have not been released. Final totals are shown only after the election closes and an administrator releases them.
        </p>
    </div>
@endif
@endsection
