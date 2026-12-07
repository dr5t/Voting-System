@extends('layouts.app')

@section('title', 'Audit Log — CampusVote Admin')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <div>
        <h1>Administrative Audit Log</h1>
        <p class="muted" style="margin: 0;">Chronological security and administrative events. Never contains passwords, tokens, or ballot choices.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-cream">Back to Dashboard</a>
</div>

<div class="card card-cream">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="actions-row" style="align-items: flex-end;">
        <div class="form-group" style="flex: 1; min-width: 220px; margin-bottom: 0;">
            <label for="action_filter">Filter by Action</label>
            <select id="action_filter" name="action">
                <option value="">All Actions</option>
                @foreach($actions as $actionOption)
                    <option value="{{ $actionOption }}" @selected($actionFilter === $actionOption)>{{ $actionOption }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-yellow">Apply Filter</button>
        @if($actionFilter !== '')
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-cream">Reset</a>
        @endif
    </form>
</div>

<div class="card">
    @if($logs->isEmpty())
        <p class="muted" style="margin: 0;">No audit entries match the current filter.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Time (IST)</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Action</th>
                        <th scope="col">Target</th>
                        <th scope="col">Summary</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td class="muted">{{ \App\Models\Election::formatIst($log->created_at) }}</td>
                            <td>{{ $log->actor?->email ?? 'System' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="muted">
                                @if($log->target_type)
                                    {{ class_basename($log->target_type) }} #{{ $log->target_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $log->summary }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="pagination-row">
                @if($logs->onFirstPage())
                    <span class="btn btn-cream btn-sm" aria-disabled="true">Previous</span>
                @else
                    <a href="{{ $logs->previousPageUrl() }}" class="btn btn-cream btn-sm">Previous</a>
                @endif
                <span class="muted">Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
                @if($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}" class="btn btn-cream btn-sm">Next</a>
                @else
                    <span class="btn btn-cream btn-sm" aria-disabled="true">Next</span>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
