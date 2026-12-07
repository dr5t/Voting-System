@extends('layouts.app')

@section('title', $election->title . ' — CampusVote Admin')

@section('content')
@php($status = $election->effectiveStatus())
@php($editable = $election->canEditSettingsOrCandidates())

<div class="flex-between" style="margin-bottom: 1.15rem;">
    <div>
        <div class="actions-row">
            <h1 style="margin: 0;">{{ $election->title }}</h1>
            @include('partials.status-badge', ['status' => $status])
        </div>
        <p class="muted" style="margin: 0.4rem 0 0;">
            {{ \App\Models\Election::formatIst($election->starts_at) }} to {{ \App\Models\Election::formatIst($election->ends_at) }}
            · Results: {{ $election->visibilityLabel() }}
        </p>
    </div>

    <div class="actions-row">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-cream btn-sm">Dashboard</a>

        @if($editable)
            <a href="{{ route('admin.elections.edit', $election) }}" class="btn btn-yellow btn-sm">Edit Settings</a>
        @endif

        @if($status === 'draft')
            <form method="POST" action="{{ route('admin.elections.open', $election) }}"
                data-confirm-title="Publish Election"
                data-confirm-body="Publishing makes this election visible to eligible voters. If the start time has already passed, voting opens immediately and candidate settings lock."
                data-confirm-label="Publish">
                @csrf
                <button type="submit" class="btn btn-lime btn-sm">
                    {{ now()->lt($election->starts_at) ? 'Publish as Scheduled' : 'Open Election' }}
                </button>
            </form>
            @if(now()->lt($election->starts_at))
                <form method="POST" action="{{ route('admin.elections.open', $election) }}"
                    data-confirm-title="Open Voting Immediately"
                    data-confirm-body="Opening immediately sets the start time to now and locks election settings and candidates. Continue?"
                    data-confirm-label="Open Now">
                    @csrf
                    <input type="hidden" name="immediate" value="1">
                    <button type="submit" class="btn btn-yellow btn-sm">Open Immediately</button>
                </form>
            @endif
        @elseif($status === 'scheduled')
            <form method="POST" action="{{ route('admin.elections.open', $election) }}"
                data-confirm-title="Open Voting Now"
                data-confirm-body="Once voting opens, candidates and election settings can no longer be edited. Continue?"
                data-confirm-label="Open Voting Now">
                @csrf
                <input type="hidden" name="immediate" value="1">
                <button type="submit" class="btn btn-lime btn-sm">Open Voting Now</button>
            </form>
        @endif

        @if($election->canClose())
            <form method="POST" action="{{ route('admin.elections.close', $election) }}"
                data-confirm-title="Close Election"
                data-confirm-body="Closing this election permanently stops voting. No additional ballots can be cast afterward."
                data-confirm-label="Close Election">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">Close Election</button>
            </form>
        @endif

        @if($election->canReleaseResults())
            <form method="POST" action="{{ route('admin.elections.release-results', $election) }}"
                data-confirm-title="Release Final Results"
                data-confirm-body="Releasing results makes the tallied totals visible to eligible voters."
                data-confirm-label="Release Results">
                @csrf
                <button type="submit" class="btn btn-lime btn-sm">Release Results</button>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <p style="margin: 0;">{{ $election->description }}</p>
    <p class="muted" style="margin: 0.75rem 0 0;">
        Eligible Voters: <strong>{{ $election->electionVoters->count() }}</strong>
        · Participation Recorded: <strong>{{ $votedCount }}</strong>
    </p>
    @if(! $editable)
        <p class="muted" style="margin: 0.45rem 0 0;">
            Voting has started or concluded. Candidates, core election settings, and cast ballots cannot be edited or deleted.
        </p>
    @endif
</div>

@if($canViewResults && $results)
    @include('partials.results', ['results' => $results])
@else
    <div class="alert alert-warning">
        Results are currently hidden by this election's visibility setting ({{ $election->visibilityLabel() }}).
    </div>
@endif

<div class="grid-2">
    <div class="card">
        <h2>Candidates ({{ $election->candidates->count() }})</h2>

        @if($election->candidates->isEmpty())
            <p class="muted">No candidates added yet.</p>
        @else
            @foreach($election->candidates as $candidate)
                <div class="candidate-card" style="margin-bottom: 0.85rem;">
                    <div class="candidate-head" style="margin-bottom: 0.65rem;">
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

                    @if($editable)
                        <form method="POST" action="{{ route('admin.candidates.update', [$election, $candidate]) }}">
                            @csrf
                            @method('PUT')
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" name="name" value="{{ $candidate->name }}" required maxlength="120">
                            </div>
                            <div class="grid-2">
                                <div class="form-group">
                                    <label>Department / Year</label>
                                    <input type="text" name="department" value="{{ $candidate->department }}" maxlength="120">
                                </div>
                                <div class="form-group">
                                    <label>Order</label>
                                    <input type="number" name="display_order" value="{{ $candidate->display_order }}" min="0" max="999">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Photo URL (Optional https://)</label>
                                <input type="url" name="photo_url" value="{{ $candidate->photo_url }}" maxlength="500">
                            </div>
                            <div class="form-group">
                                <label>Short Profile / Manifesto</label>
                                <textarea name="manifesto" maxlength="1000">{{ $candidate->manifesto }}</textarea>
                            </div>
                            <div class="actions-row">
                                <button type="submit" class="btn btn-yellow btn-sm">Save Candidate</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.candidates.destroy', [$election, $candidate]) }}" style="margin-top: 0.55rem;"
                            data-confirm-title="Remove Candidate"
                            data-confirm-body="Remove {{ $candidate->name }} from this election?"
                            data-confirm-label="Remove Candidate">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Remove Candidate</button>
                        </form>
                    @else
                        @if($candidate->manifesto)
                            <p style="margin: 0.4rem 0 0;">{{ $candidate->manifesto }}</p>
                        @endif
                    @endif
                </div>
            @endforeach
        @endif

        @if($editable)
            <hr style="border: 0; border-top: 2px solid var(--ink); margin: 1.15rem 0;">
            <h3>Add Candidate</h3>
            <form method="POST" action="{{ route('admin.candidates.store', $election) }}" data-loading-submit>
                @csrf
                <div class="form-group">
                    <label for="cand_name">Candidate Name</label>
                    <input id="cand_name" type="text" name="name" required maxlength="120">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="cand_dept">Department / Year (Optional)</label>
                        <input id="cand_dept" type="text" name="department" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="cand_order">Display Order</label>
                        <input id="cand_order" type="number" name="display_order" value="{{ $election->candidates->count() + 1 }}" min="0" max="999">
                    </div>
                </div>
                <div class="form-group">
                    <label for="cand_photo">Photo URL (Optional https://)</label>
                    <input id="cand_photo" type="url" name="photo_url" maxlength="500">
                </div>
                <div class="form-group">
                    <label for="cand_manifesto">Short Profile / Manifesto (Optional)</label>
                    <textarea id="cand_manifesto" name="manifesto" maxlength="1000"></textarea>
                </div>
                <button type="submit" class="btn btn-lime">Add Candidate</button>
            </form>
        @endif
    </div>

    <div class="card">
        <div class="flex-between" style="margin-bottom: 0.75rem;">
            <h2 style="margin: 0;">Eligible Voters</h2>
            <a href="{{ route('admin.voters.index') }}" class="btn btn-yellow btn-sm">Voter Approvals</a>
        </div>

        @if($status !== 'closed')
            @if($availableVoters->isNotEmpty())
                <form method="POST" action="{{ route('admin.elections.voters.assign', $election) }}" style="margin-bottom: 1rem;">
                    @csrf
                    <div class="form-group">
                        <label>Assign Approved Voters</label>
                        <div class="checkbox-list">
                            @foreach($availableVoters as $voter)
                                <label class="checkbox-item">
                                    <input type="checkbox" name="user_ids[]" value="{{ $voter->id }}">
                                    <span>
                                        {{ $voter->name }}
                                        @if($voter->student_id)
                                            ({{ $voter->student_id }})
                                        @endif
                                        — {{ $voter->email }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <button type="submit" class="btn btn-lime btn-sm">Add Selected Voters</button>
                </form>
            @else
                <p class="muted">No unassigned approved voters available yet.</p>
                <div class="actions-row" style="margin-bottom: 1rem;">
                    <a href="{{ route('admin.voters.index') }}" class="btn btn-yellow btn-sm">Add or Approve Voters</a>
                </div>
            @endif
        @endif

        @if($election->electionVoters->isEmpty())
            <p class="muted">No eligible voters assigned yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Voter</th>
                            <th>Participation</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($election->electionVoters as $ev)
                            <tr>
                                <td>
                                    <strong>{{ $ev->user->name }}</strong>
                                    <div class="muted">{{ $ev->user->student_id ? $ev->user->student_id . ' · ' : '' }}{{ $ev->user->email }}</div>
                                </td>
                                <td>
                                    @if($ev->has_voted)
                                        <span class="badge badge-open">Voted</span>
                                    @else
                                        <span class="badge badge-draft">Not Voted</span>
                                    @endif
                                </td>
                                <td>
                                    @if(! $ev->has_voted && $status !== 'closed')
                                        <form method="POST" action="{{ route('admin.elections.voters.remove', [$election, $ev]) }}"
                                            data-confirm-title="Revoke Election Eligibility"
                                            data-confirm-body="Remove {{ $ev->user->name }} from this election's eligible voter list?"
                                            data-confirm-label="Revoke">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                        </form>
                                    @else
                                        <span class="muted">Locked</span>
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
