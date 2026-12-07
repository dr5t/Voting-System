@extends('layouts.app')

@section('title', 'Results: ' . $election->title . ' — CampusVote Admin')

@section('content')
<div class="flex-between" style="margin-bottom: 1.15rem;">
    <div>
        <div class="actions-row">
            <h1 style="margin: 0;">{{ $election->title }} — Results</h1>
            @include('partials.status-badge', ['status' => $election->effectiveStatus()])
        </div>
        <p class="muted" style="margin: 0.35rem 0 0;">
            {{ \App\Models\Election::formatIst($election->starts_at) }} to {{ \App\Models\Election::formatIst($election->ends_at) }}
        </p>
    </div>
    <div class="actions-row">
        <a href="{{ route('admin.elections.show', $election) }}" class="btn btn-cream">Back to Election</a>
        <a href="{{ route('admin.exports.turnout', ['election_id' => $election->id]) }}" class="btn btn-yellow">Export Turnout CSV</a>
    </div>
</div>

@if($canViewResults && $results)
    @include('partials.results', ['results' => $results])
@else
    <div class="card">
        <h2>Results Have Not Been Released</h2>
        <p class="muted" style="margin: 0;">
            Results are only displayed after the election closes and an administrator releases them.
        </p>
        @if($election->canReleaseResults())
            <form method="POST" action="{{ route('admin.elections.release-results', $election) }}" style="margin-top: 1rem;"
                data-confirm-title="Release Final Results"
                data-confirm-body="Releasing results makes the tallied totals visible to eligible voters."
                data-confirm-label="Release Results">
                @csrf
                <button type="submit" class="btn btn-lime">Release Results Now</button>
            </form>
        @endif
    </div>
@endif
@endsection
