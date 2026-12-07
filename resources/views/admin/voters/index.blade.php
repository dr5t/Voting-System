@extends('layouts.app')

@section('title', 'Voters & Approvals — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <div>
        <h1>Voters &amp; Approvals</h1>
        <p class="muted" style="margin: 0;">Approve self-registered students, verify CampusVote Voter IDs, or create pre-approved voter accounts.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-cream">Back to Dashboard</a>
</div>

<div class="card card-cream">
    <h2>Verify CampusVote Voter ID</h2>
    <form method="GET" action="{{ route('admin.voters.index') }}" class="actions-row" style="align-items: flex-end;">
        <div class="form-group" style="flex: 1; min-width: 220px; margin-bottom: 0;">
            <label for="verify_card">Voter Card Number</label>
            <input id="verify_card" type="text" name="verify_card" value="{{ $verifiedCardQuery ?? '' }}" placeholder="CV-XXXX-XXXX-XXXX" maxlength="32">
        </div>
        <button type="submit" class="btn btn-yellow">Verify Card</button>
        @if($verifiedCardQuery)
            <a href="{{ route('admin.voters.index') }}" class="btn btn-cream">Clear</a>
        @endif
    </form>

    @if($verifiedCardQuery)
        @if($verifiedVoter)
            <div class="alert alert-success" style="margin-top: 1rem; margin-bottom: 0;">
                Valid CampusVote Voter ID ({{ $verifiedVoter->voter_card_number }}):
                <strong>{{ $verifiedVoter->name }}</strong>
                @if($verifiedVoter->student_id)
                    · {{ $verifiedVoter->student_id }}
                @endif
                · {{ $verifiedVoter->email }}
            </div>
        @else
            <div class="alert alert-warning" style="margin-top: 1rem; margin-bottom: 0;">
                No active approved CampusVote Voter ID matched "{{ $verifiedCardQuery }}".
            </div>
        @endif
    @endif
</div>

<div class="grid-2">
    <div class="card">
        <h2>Register Approved Voter</h2>
        <form method="POST" action="{{ route('admin.voters.store') }}" data-loading-submit>
            @csrf

            <div class="form-group">
                <label for="name">Full Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255">
            </div>

            <div class="form-group">
                <label for="student_id">Student ID (Optional)</label>
                <input id="student_id" type="text" name="student_id" value="{{ old('student_id') }}" maxlength="50">
            </div>

            <div class="form-group">
                <label for="email">Institutional Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255">
            </div>

            <div class="form-group">
                <label for="password">Initial Password (min 8 chars, letters &amp; numbers)</label>
                <input id="password" type="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-lime">Create &amp; Approve Voter</button>
        </form>
    </div>

    <div class="card">
        <h2>Registered Voters ({{ $voters->count() }})</h2>
        @if($voters->isEmpty())
            <p class="muted">No voter accounts registered yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Voter</th>
                            <th>Voter ID</th>
                            <th>Approval</th>
                            <th>Elections</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($voters as $voter)
                            <tr>
                                <td>
                                    <strong>{{ $voter->name }}</strong>
                                    <div class="muted">
                                        {{ $voter->student_id ? $voter->student_id . ' · ' : '' }}{{ $voter->email }}
                                    </div>
                                </td>
                                <td>
                                    @if($voter->is_approved && $voter->voter_card_number)
                                        <code>{{ $voter->voter_card_number }}</code>
                                    @else
                                        <span class="muted">Not issued</span>
                                    @endif
                                </td>
                                <td>
                                    @if($voter->is_approved)
                                        <span class="badge badge-open">Approved</span>
                                    @else
                                        <span class="badge badge-scheduled">Pending</span>
                                    @endif
                                </td>
                                <td>{{ $voter->election_participations_count }}</td>
                                <td>
                                    @if(! $voter->is_approved)
                                        <form method="POST" action="{{ route('admin.voters.approve', $voter) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-lime btn-sm">Approve</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.voters.revoke', $voter) }}"
                                            data-confirm-title="Revoke Voter Approval"
                                            data-confirm-body="Revoke approval for {{ $voter->name }}? They will be unable to sign in, view their Voter ID, or cast new ballots until re-approved."
                                            data-confirm-label="Revoke Approval">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
