@extends('layouts.app')

@section('title', 'My Elections — CampusVote')

@section('content')
<div class="card card-yellow" style="margin-bottom: 1.35rem;">
    <div class="flex-between">
        <div>
            <h1 style="margin-bottom: 0.25rem;">Welcome, {{ auth()->user()->name }}</h1>
            <p class="muted" style="color: var(--ink); margin: 0;">
                Review elections where you are eligible to participate. All times are shown in Asia/Kolkata (IST).
            </p>
        </div>
        <div class="actions-row">
            @if(auth()->user()->canAccessVoterCard())
                <a href="{{ route('voter.card.show') }}" class="btn btn-lime">View Voter ID</a>
            @endif
            <a href="{{ route('voter.my-votes') }}" class="btn btn-cream">My Votes History</a>
        </div>
    </div>
</div>

@if(auth()->user()->canAccessVoterCard())
    <div class="card card-cream" style="margin-bottom: 1.35rem;">
        <div class="flex-between">
            <div>
                <div class="muted" style="font-weight: 700;">CampusVote Voter ID</div>
                <div style="font-size: 1.2rem; font-weight: 800; letter-spacing: 0.04em;">
                    {{ auth()->user()->voter_card_number }}
                </div>
                <div class="muted">Approved Voter · Ready for print or PDF export</div>
            </div>
            <div class="actions-row">
                <a href="{{ route('voter.card.show') }}" class="btn btn-lime btn-sm">View Voter ID</a>
                <a href="{{ route('voter.card.print') }}" class="btn btn-yellow btn-sm">Print / Save PDF</a>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-warning">
        Your CampusVote Voter ID is unavailable until an administrator approves your voter account.
    </div>
@endif

@if($elections->isEmpty())
    <div class="card">
        <h2>No Assigned Elections</h2>
        <p class="muted" style="margin: 0;">You are not currently assigned to any published elections.</p>
    </div>
@else
    @foreach($elections as $election)
        @php($status = $election->effectiveStatus())
        @php($participation = $election->electionVoters->first())
        <div class="card">
            <div class="flex-between">
                <div style="max-width: 720px;">
                    <div class="actions-row" style="margin-bottom: 0.45rem;">
                        <h2 style="margin: 0;">{{ $election->title }}</h2>
                        @include('partials.status-badge', ['status' => $status])
                        @if($participation?->has_voted)
                            <span class="badge badge-open">Participated</span>
                        @else
                            <span class="badge badge-scheduled">Eligible</span>
                        @endif
                    </div>
                    <p class="muted" style="margin: 0.35rem 0;">
                        <strong>Window:</strong> {{ \App\Models\Election::formatIst($election->starts_at) }} to {{ \App\Models\Election::formatIst($election->ends_at) }}
                        · {{ $election->candidates_count }} candidate(s)
                    </p>
                    <p style="margin: 0.35rem 0 0;">{{ $election->description }}</p>
                </div>

                <div>
                    @if($status === 'open' && ! $participation?->has_voted)
                        <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-lime">Vote now</a>
                    @else
                        <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-yellow">View Election</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
@endif
@endsection
