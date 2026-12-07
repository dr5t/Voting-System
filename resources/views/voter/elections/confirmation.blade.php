@extends('layouts.app')

@section('title', 'Vote Recorded — CampusVote')

@section('content')
<div class="auth-wrap" style="max-width: 580px;">
    <div class="card">
        <span class="badge badge-open" style="margin-bottom: 0.85rem;">Participation Confirmed</span>
        <h1>Your Vote Has Been Recorded</h1>
        <p>
            Your participation for <strong>{{ $election->title }}</strong> is complete.
        </p>

        <div class="card card-cream" style="box-shadow: none; margin: 1rem 0;">
            <div class="muted">Participation Receipt Reference</div>
            <div style="font-size: 1.3rem; font-weight: 800; letter-spacing: 0.04em;">{{ $receiptCode }}</div>
            <div class="muted" style="margin-top: 0.35rem;">
                Recorded: {{ \App\Models\Election::formatIst($participation->updated_at) }}
            </div>
        </div>

        <p class="muted">
            To protect ballot privacy, your candidate choice is stored separately from your voter participation record and is not included on this receipt. Votes are final and cannot be modified.
        </p>

        <div class="actions-row" style="margin-top: 1.25rem;">
            <a href="{{ route('voter.dashboard') }}" class="btn btn-lime">Return to Elections</a>
            <a href="{{ route('voter.my-votes') }}" class="btn btn-yellow">My Votes</a>
            @if($canViewResults)
                <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-cream">View Results</a>
            @endif
        </div>
    </div>
</div>
@endsection
