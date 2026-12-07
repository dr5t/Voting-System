@extends('layouts.app')

@section('title', 'Admin Dashboard — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1.15rem;">
    <div>
        <h1>Admin Dashboard</h1>
        <p class="muted" style="margin: 0;">Manage campus elections, candidate slates, voter approvals, announcements, exports, and audit records.</p>
    </div>
    <div class="actions-row">
        <a href="{{ route('admin.voters.index') }}" class="btn btn-yellow btn-sm">Voters &amp; Approvals</a>
        <a href="{{ route('admin.announcements.index') }}" class="btn btn-cream btn-sm">Announcements</a>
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
    <div class="flex-between" style="margin-bottom: 0.75rem;">
        <h2 style="margin: 0;">Elections</h2>
        <div class="actions-row">
            <a href="{{ route('admin.exports.turnout') }}" class="btn btn-cream btn-sm">Export Turnout CSV</a>
            <a href="{{ route('admin.exports.eligibility') }}" class="btn btn-cream btn-sm">Export Eligibility CSV</a>
        </div>
    </div>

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
                        <th scope="col">Title</th>
                        <th scope="col">Status</th>
                        <th scope="col">Window (IST)</th>
                        <th scope="col">Candidates</th>
                        <th scope="col">Eligible</th>
                        <th scope="col">Ballots</th>
                        <th scope="col">Action</th>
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
                                <div class="actions-row">
                                    <a href="{{ route('admin.elections.show', $election) }}" class="btn btn-cream btn-sm">Manage</a>
                                    <a href="{{ route('admin.elections.results', $election) }}" class="btn btn-yellow btn-sm">Results</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <div class="flex-between" style="margin-bottom: 0.75rem;">
        <h2 style="margin: 0;">Recent Audit Log</h2>
        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-cream btn-sm">View All Logs</a>
    </div>
    @if($auditLogs->isEmpty())
        <p class="muted" style="margin: 0;">No administrative or security events recorded yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Time (IST)</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Action</th>
                        <th scope="col">Summary</th>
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
