@extends('layouts.app')

@section('title', 'Admin Dashboard — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1.15rem;">
    <div>
        <h1>Admin Dashboard</h1>
        <p class="muted" style="margin: 0;">Manage campus elections, candidate slates, voter approvals, and audit records.</p>
    </div>
    <div class="actions-row">
        <a href="{{ route('admin.voters.index') }}" class="btn btn-yellow">Voters &amp; Approvals</a>
        <a href="{{ route('admin.elections.create') }}" class="btn btn-lime">+ Create Election</a>
    </div>
</div>

<div class="grid-stats">
    <div class="stat-card">
        <div class="muted">Total Elections</div>
        <div class="stat-value">{{ $stats['elections'] }}</div>
    </div>
    <div class="stat-card accent-lime">
        <div class="muted" style="color: var(--ink);">Open Elections</div>
        <div class="stat-value">{{ $stats['open_elections'] }}</div>
    </div>
    <div class="stat-card accent-yellow">
        <div class="muted" style="color: var(--ink);">Aggregate Turnout</div>
        <div class="stat-value">{{ number_format($stats['turnout_rate'], 1) }}%</div>
    </div>
    <div class="stat-card">
        <div class="muted">Voters (Pending)</div>
        <div class="stat-value">{{ $stats['voters'] }} <span style="font-size: 1rem;">({{ $stats['pending_approvals'] }})</span></div>
    </div>
    <div class="stat-card">
        <div class="muted">Ballots Cast</div>
        <div class="stat-value">{{ $stats['ballots'] }}</div>
    </div>
</div>

<div class="card">
    <h2>Elections</h2>
    @if($elections->isEmpty())
        <p class="muted" style="margin: 0 0 0.9rem;">No elections have been created yet. Create an election or approve voter accounts to get started.</p>
        <div class="actions-row">
            <a href="{{ route('admin.elections.create') }}" class="btn btn-lime btn-sm">+ Create First Election</a>
            <a href="{{ route('admin.voters.index') }}" class="btn btn-yellow btn-sm">Add or Approve Voters</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Window (IST)</th>
                        <th>Candidates</th>
                        <th>Eligible</th>
                        <th>Ballots</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($elections as $election)
                        @php($status = $election->effectiveStatus())
                        <tr>
                            <td>
                                <strong>{{ $election->title }}</strong>
                                <div class="muted">{{ $election->visibilityLabel() }}</div>
                            </td>
                            <td>@include('partials.status-badge', ['status' => $status])</td>
                            <td class="muted">
                                {{ \App\Models\Election::formatIst($election->starts_at) }}<br>
                                to {{ \App\Models\Election::formatIst($election->ends_at) }}
                            </td>
                            <td>{{ $election->candidates_count }}</td>
                            <td>{{ $election->election_voters_count }}</td>
                            <td>{{ $election->ballots_count }}</td>
                            <td>
                                <a href="{{ route('admin.elections.show', $election) }}" class="btn btn-cream btn-sm">Manage</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <h2>Recent Audit Log</h2>
    @if($auditLogs->isEmpty())
        <p class="muted" style="margin: 0;">No administrative or security events recorded yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Time (IST)</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Summary</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($auditLogs as $log)
                        <tr>
                            <td class="muted">{{ \App\Models\Election::formatIst($log->created_at) }}</td>
                            <td>{{ $log->actor?->email ?? 'System' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->summary }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
