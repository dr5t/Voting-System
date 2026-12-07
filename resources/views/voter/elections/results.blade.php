@extends('layouts.app')

@section('title', 'Results: ' . $election->title . ' — CampusVote')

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
        <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-yellow">Election Details</a>
        <a href="{{ route('voter.dashboard') }}" class="btn btn-cream">Back to Elections</a>
    </div>
</div>

@if($canViewResults && $results)
    @include('partials.results', ['results' => $results])
@else
    <div class="card">
        <h2>Results Have Not Been Released</h2>
        <p class="muted" style="margin: 0;">
            Results remain hidden until this election closes and an authorized administrator releases them.
        </p>
    </div>
@endif
@endsection
