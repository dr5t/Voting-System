@extends('layouts.app')

@section('title', 'My Voter ID — CampusVote')

@section('content')
<div class="flex-between no-print" style="margin-bottom: 1.15rem;">
    <div>
        <h1>CampusVote Voter ID</h1>
        <p class="muted" style="margin: 0;">Your digital CampusVote voter card for campus elections.</p>
    </div>
    <div class="actions-row">
        <a href="{{ route('voter.dashboard') }}" class="btn btn-cream">Back to Elections</a>
        <a href="{{ route('voter.card.print') }}" class="btn btn-yellow">Print-Friendly View</a>
        <button type="button" class="btn btn-lime" data-print-trigger>Print / Save PDF</button>
    </div>
</div>

@include('partials.voter-id-card', ['voter' => $voter, 'cardNumber' => $cardNumber])
@endsection
