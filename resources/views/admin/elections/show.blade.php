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
        <a href="{{ route('admin.elections.results', $election) }}" class="btn btn-cream btn-sm">Results Page</a>
        <a href="{{ route('admin.exports.eligibility', ['election_id' => $election->id]) }}" class="btn btn-cream btn-sm">Eligibility CSV</a>
        <a href="{{ route('admin.exports.turnout', ['election_id' => $election->id]) }}" class="btn btn-cream btn-sm">Turnout CSV</a>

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

<section class="card card-cream" aria-labelledby="health-heading">
    <div class="flex-between" style="margin-bottom: 0.75rem;">
        <h2 id="health-heading" style="margin: 0;">Election Health &amp; Status</h2>
        <span class="badge {{ empty($health['warnings']) ? 'badge-open' : 'badge-scheduled' }}">
            {{ empty($health['warnings']) ? 'Healthy' : count($health['warnings']) . ' Attention Item(s)' }}
        </span>
    </div>

    <div class="health-grid">
        <div class="health-item">
            <div class="muted">Lifecycle State</div>
            <strong>{{ $health['status'] }}</strong>
        </div>
        <div class="health-item">
            <div class="muted">Schedule Window</div>
            <strong>{{ $health['window_valid'] ? 'Valid (IST)' : 'Invalid Window' }}</strong>
        </div>
        <div class="health-item">
            <div class="muted">Candidates</div>
            <strong>{{ $health['candidates_count'] }}</strong>
        </div>
        <div class="health-item">
            <div class="muted">Eligible Voters</div>
            <strong>{{ $health['eligible_count'] }}</strong>
        </div>
        <div class="health-item">
            <div class="muted">Participation</div>
            <strong>{{ $health['participated_count'] }} / {{ $health['eligible_count'] }}</strong>
        </div>
        <div class="health-item">
            <div class="muted">Results Status</div>
            <strong>{{ $health['results_released'] ? 'Released' : 'Not Released' }}</strong>
        </div>
    </div>

    @if(! empty($health['warnings']))
        <div class="alert alert-warning" style="margin-top: 0.9rem; margin-bottom: 0;">
            <strong>Configuration Warnings:</strong>
            <ul>
                @foreach($health['warnings'] as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</section>

<div class="card">
    <h2>Details &amp; Rules</h2>
    <p style="margin: 0;">{{ $election->description }}</p>
    @if($election->rules)
        <div style="margin-top: 0.85rem; padding-top: 0.85rem; border-top: 2px solid #E2DDD2;">
            <strong>Rules &amp; Instructions:</strong>
            <p style="margin: 0.35rem 0 0; white-space: pre-line;">{{ $election->rules }}</p>
        </div>
    @endif
    @if(! $editable)
        <p class="muted" style="margin: 0.75rem 0 0;">
            Voting has started or concluded. Candidates, core election settings, and cast ballots cannot be edited or deleted.
        </p>
    @endif
</div>

@if($canViewResults && $results)
    @include('partials.results', ['results' => $results])
@else
    <div class="alert alert-warning">
        Results have not been released. Results remain hidden until this election closes and an administrator releases them.
    </div>
@endif

<div class="grid-2">
    <div class="card">
        <h2>Candidates ({{ $election->candidates->count() }})</h2>

        @if($election->candidates->isEmpty())
            <p class="muted">No candidates added yet. Add candidates below before opening this election.</p>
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
                        <form method="POST" action="{{ route('admin.candidates.update', [$election, $candidate]) }}" enctype="multipart/form-data">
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
                                <label>Upload Photo (JPG, PNG, WebP · max 2 MB)</label>
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                            </div>
                            <div class="form-group">
                                <label>Photo URL (Optional https://)</label>
                                <input type="url" name="photo_url" value="{{ $candidate->photo_url }}" maxlength="500">
                            </div>
                            <div class="form-group">
                                <label>Manifesto</label>
                                <textarea name="manifesto" maxlength="1000">{{ $candidate->manifesto }}</textarea>
                            </div>
                            <div class="form-group">
                                <label>Key Points / Promises (One per line)</label>
                                <textarea name="key_points" maxlength="1500">{{ $candidate->key_points }}</textarea>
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
                        @if(count($candidate->keyPointsList()) > 0)
                            <ul class="key-points-list">
                                @foreach($candidate->keyPointsList() as $point)
                                    <li>{{ $point }}</li>
                                @endforeach
                            </ul>
                        @endif
                    @endif
                </div>
            @endforeach
        @endif

        @if($editable)
            <hr style="border: 0; border-top: 2px solid var(--ink); margin: 1.15rem 0;">
            <h3>Add Candidate</h3>
            <form method="POST" action="{{ route('admin.candidates.store', $election) }}" enctype="multipart/form-data" data-loading-submit>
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
                    <label for="cand_photo_file">Upload Photo (Optional JPG, PNG, WebP · max 2 MB)</label>
                    <input id="cand_photo_file" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="form-group">
                    <label for="cand_photo">Or Photo URL (Optional https://)</label>
                    <input id="cand_photo" type="url" name="photo_url" maxlength="500">
                </div>
                <div class="form-group">
                    <label for="cand_manifesto">Manifesto (Optional)</label>
                    <textarea id="cand_manifesto" name="manifesto" maxlength="1000"></textarea>
                </div>
                <div class="form-group">
                    <label for="cand_points">Key Points / Promises (Optional, one per line)</label>
                    <textarea id="cand_points" name="key_points" maxlength="1500"></textarea>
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
                            <th scope="col">Voter</th>
                            <th scope="col">Participation</th>
                            <th scope="col">Action</th>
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

<div class="card">
    <div class="flex-between" style="margin-bottom: 0.75rem;">
        <h2 style="margin: 0;">Election Announcements ({{ $election->announcements->count() }})</h2>
        <a href="{{ route('admin.announcements.index') }}" class="btn btn-yellow btn-sm">Manage Announcements</a>
    </div>
    @if($election->announcements->isEmpty())
        <p class="muted" style="margin: 0;">No announcements linked to this election yet.</p>
    @else
        @foreach($election->announcements as $announcement)
            <div class="announcement-card">
                <div class="flex-between">
                    <strong>{{ $announcement->title }}</strong>
                    <span class="badge {{ $announcement->is_published ? 'badge-open' : 'badge-draft' }}">
                        {{ $announcement->is_published ? 'Published' : 'Draft' }}
                    </span>
                </div>
                <p style="margin: 0.4rem 0 0;">{{ $announcement->body }}</p>
            </div>
        @endforeach
    @endif
</div>
@endsection
