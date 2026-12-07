@extends('layouts.app')

@section('title', 'My Votes — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <div>
        <h1>My Votes</h1>
        <p class="muted" style="margin: 0;">Your election participation history. Candidate selections are never shown here.</p>
    </div>
    <a href="{{ route('voter.dashboard') }}" class="btn btn-cream">Back to Elections</a>
</div>

<div class="card">
    @if($participations->isEmpty())
        <p class="muted" style="margin: 0;">You have no published election participation records yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Election</th>
                        <th>Election Status</th>
                        <th>Submission Status</th>
                        <th>Window (IST)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($participations as $item)
                        @php($election = $item->election)
                        @php($status = $election->effectiveStatus())
                        <tr>
                            <td><strong>{{ $election->title }}</strong></td>
                            <td>@include('partials.status-badge', ['status' => $status])</td>
                            <td>
                                @if($item->has_voted)
                                    <span class="badge badge-open">Vote Recorded</span>
                                @elseif($status === 'closed')
                                    <span class="badge badge-closed">Closed · Not Voted</span>
                                @elseif($status === 'scheduled')
                                    <span class="badge badge-scheduled">Scheduled · Pending</span>
                                @else
                                    <span class="badge badge-yellow" style="background: var(--yellow);">Open · Action Needed</span>
                                @endif
                            </td>
                            <td class="muted">
                                {{ \App\Models\Election::formatIst($election->starts_at) }}<br>
                                to {{ \App\Models\Election::formatIst($election->ends_at) }}
                            </td>
                            <td>
                                @if($item->has_voted)
                                    <a href="{{ route('voter.elections.confirmation', $election) }}" class="btn btn-cream btn-sm">Receipt</a>
                                @elseif($status === 'open')
                                    <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-lime btn-sm">Vote now</a>
                                @else
                                    <a href="{{ route('voter.elections.show', $election) }}" class="btn btn-yellow btn-sm">View</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
