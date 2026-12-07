@extends('layouts.app')

@section('title', $election->title . ' — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <div>
        <div class="actions-row">
            <h1 style="margin: 0;">{{ $election->title }}</h1>
            @include('partials.status-badge', ['status' => $effectiveStatus])
        </div>
        <p class="muted" style="margin: 0.4rem 0 0;">
            {{ \App\Models\Election::formatIst($election->starts_at) }} to {{ \App\Models\Election::formatIst($election->ends_at) }}
        </p>
    </div>
    <a href="{{ route('voter.dashboard') }}" class="btn btn-cream">Back to Elections</a>
</div>

<div class="card">
    <p style="margin: 0;">{{ $election->description }}</p>
</div>

@if($participation->has_voted)
    <div class="alert alert-success">
        Your vote has already been recorded for this election. Votes are final and cannot be changed or resubmitted.
        <a href="{{ route('voter.elections.confirmation', $election) }}" style="margin-left: 0.5rem; font-weight: 800;">View Receipt</a>
    </div>
@elseif($effectiveStatus === 'scheduled')
    <div class="alert alert-warning">
        Voting is not open yet. This election is scheduled to open on {{ \App\Models\Election::formatIst($election->starts_at) }}.
    </div>
@elseif($effectiveStatus === 'closed')
    <div class="alert alert-warning">
        This election has ended and is no longer accepting ballots.
    </div>
@elseif($effectiveStatus === 'open')
    <div class="card">
        <h2>Official Ballot</h2>
        <p class="muted">Select one candidate, review your choice, and confirm to submit your final ballot.</p>

        @if($election->candidates->isEmpty())
            <p class="muted">No candidates are available in this election.</p>
        @else
            <div class="alert alert-danger" data-ballot-client-error hidden></div>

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

@if(! $participation->has_voted && $effectiveStatus !== 'open' && $election->candidates->isNotEmpty())
    <div class="card">
        <h2>Candidates</h2>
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
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($canViewResults && $results)
    @include('partials.results', ['results' => $results])
@else
    <div class="card">
        <h2>Results</h2>
        <p class="muted" style="margin: 0;">
            Results are currently hidden ({{ $election->visibilityLabel() }}).
        </p>
    </div>
@endif
@endsection
