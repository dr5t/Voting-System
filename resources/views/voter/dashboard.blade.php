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
        <a href="{{ route('voter.my-votes') }}" class="btn btn-cream">My Votes History</a>
    </div>
</div>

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
