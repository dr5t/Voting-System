@extends('layouts.app')

@section('title', 'My Elections — CampusVote')

@section('content')
<div class="card card-yellow" style="margin-bottom: 1.35rem;">
    <div class="flex-between">
        <div>
            <h1 style="margin-bottom: 0.25rem;">Welcome, {{ auth()->user()->name }}</h1>
            <p class="muted" style="color: var(--ink); margin: 0;">
                Review election schedules, announcements, and your eligibility. All times are shown in Asia/Kolkata (IST).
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
    <div class="alert alert-warning" role="status">
        Pending account approval: Your CampusVote Voter ID and voting access require administrator approval.
    </div>
@endif

<section class="card" aria-labelledby="voter-announcements-heading">
    <h2 id="voter-announcements-heading">Election Announcements</h2>
    @if($announcements->isEmpty())
        <p class="muted" style="margin: 0;">No announcements have been published right now.</p>
    @else
        @foreach($announcements as $announcement)
            @php($isRead = $announcement->isReadBy(auth()->user()))
            <div class="announcement-card {{ $isRead ? '' : 'announcement-unread' }}">
                <div class="flex-between" style="margin-bottom: 0.35rem;">
                    <div class="actions-row">
                        <strong>{{ $announcement->title }}</strong>
                        <span class="badge {{ $isRead ? 'badge-closed' : 'badge-lime' }}">
                            {{ $isRead ? 'Read' : 'Unread' }}
                        </span>
                    </div>
                    <span class="muted">
                        {{ $announcement->election?->title ?? 'Campus-Wide' }}
                        · {{ \App\Models\Election::formatIst($announcement->published_at ?? $announcement->created_at) }}
                    </span>
                </div>
                <p style="margin: 0 0 0.65rem;">{{ $announcement->body }}</p>
                @if(! $isRead)
                    <form method="POST" action="{{ route('voter.announcements.read', $announcement) }}">
                        @csrf
                        <button type="submit" class="btn btn-cream btn-sm">Mark as Read</button>
                    </form>
                @endif
            </div>
        @endforeach
    @endif
</section>

<section aria-labelledby="voter-elections-heading">
    <h2 id="voter-elections-heading" class="sr-only">Elections</h2>
    @if($elections->isEmpty())
        <div class="card">
            <h3>No Published Elections</h3>
            <p class="muted" style="margin: 0;">No campus elections are currently published.</p>
        </div>
    @else
        @foreach($elections as $item)
            @php($election = $item['election'])
            @php($participation = $item['participation'])
            @php($voterStatus = $item['voterStatus'])
            @php($status = $election->effectiveStatus())
            <article class="card">
                <div class="flex-between">
                    <div style="max-width: 720px;">
                        <div class="actions-row" style="margin-bottom: 0.45rem;">
                            <h3 style="margin: 0; font-size: 1.25rem;">{{ $election->title }}</h3>
                            @include('partials.status-badge', ['status' => $status])
                            <span class="badge {{ $voterStatus['badge'] }}">{{ $voterStatus['label'] }}</span>
                        </div>
                        <p class="muted" style="margin: 0.35rem 0;">
                            <strong>Window:</strong> {{ \App\Models\Election::formatIst($election->starts_at) }} to {{ \App\Models\Election::formatIst($election->ends_at) }}
                            · {{ $election->candidates_count }} candidate(s)
                        </p>
                        <p style="margin: 0.35rem 0 0;">{{ $election->description }}</p>
                        <p class="muted" style="margin: 0.45rem 0 0;">{{ $voterStatus['message'] }}</p>
                    </div>

                    <div class="actions-row">
                        @if($voterStatus['can_vote'])
                            <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-lime">Vote now</a>
                        @elseif($participation)
                            <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-yellow">View Election</a>
                            @if($election->canViewResults(auth()->user()))
                                <a href="{{ route('voter.elections.results', $election) }}" class="btn btn-cream">View Results</a>
                            @endif
                        @else
                            <span class="btn btn-cream" aria-disabled="true">Not Eligible</span>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    @endif
</section>
@endsection
