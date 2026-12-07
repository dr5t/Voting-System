<div class="card">
    <div class="flex-between" style="margin-bottom: 1rem;">
        <div>
            <h2 style="margin: 0;">Election Results</h2>
            <p class="muted" style="margin: 0.25rem 0 0;">
                Total Ballots Cast: <strong>{{ $results['total_votes'] }}</strong>
                @if($results['eligible_count'] > 0 && $results['turnout_percentage'] !== null)
                    · Turnout: <strong>{{ $results['participated_count'] }} / {{ $results['eligible_count'] }}</strong>
                    ({{ number_format($results['turnout_percentage'], 1) }}%)
                @endif
            </p>
        </div>
        <div class="actions-row">
            @if($results['is_tie'])
                <span class="badge badge-scheduled">Result Status: Tie for First Place</span>
            @elseif($results['total_votes'] > 0)
                <span class="badge badge-open">Results Released</span>
            @else
                <span class="badge badge-closed">No Ballots Cast</span>
            @endif
        </div>
    </div>

    @if($results['rows']->isEmpty())
        <p class="muted" style="margin: 0;">No candidates were configured for this election.</p>
    @elseif($results['total_votes'] === 0)
        <div class="alert alert-warning" style="margin-bottom: 1rem;">
            Zero ballots were cast in this election. All candidate totals are 0 (0.0%).
        </div>
    @elseif($results['is_tie'])
        <div class="alert alert-warning" style="margin-bottom: 1rem;">
            Multiple candidates are tied for the highest vote count ({{ $results['top_votes'] }} {{ $results['top_votes'] === 1 ? 'vote' : 'votes' }} each).
        </div>
    @endif

    @if($results['rows']->isNotEmpty())
        <div aria-label="Candidate vote share chart">
            @foreach($results['rows'] as $row)
                @php($pct = min(100, max(0, $row['percentage'])))
                <div class="result-row">
                    <div class="flex-between">
                        <div>
                            <strong>{{ $row['candidate']->name }}</strong>
                            @if($row['candidate']->department)
                                <span class="muted">({{ $row['candidate']->department }})</span>
                            @endif
                            @if($row['is_leader'])
                                <span class="badge {{ $results['is_tie'] ? 'badge-scheduled' : 'badge-open' }}" style="margin-left: 0.35rem;">
                                    {{ $results['is_tie'] ? 'Tied Lead' : 'Leading' }}
                                </span>
                            @endif
                        </div>
                        <div>
                            <strong>{{ $row['votes'] }}</strong>
                            <span class="muted">{{ $row['votes'] === 1 ? 'vote' : 'votes' }} ({{ number_format($row['percentage'], 1) }}%)</span>
                        </div>
                    </div>
                    <div
                        class="progress-track"
                        role="progressbar"
                        aria-label="{{ $row['candidate']->name }}: {{ $row['votes'] }} votes, {{ number_format($row['percentage'], 1) }} percent"
                        aria-valuenow="{{ number_format($pct, 1, '.', '') }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                    >
                        <div class="progress-fill {{ $row['is_leader'] ? 'progress-fill-leader' : '' }}" @style(['width: ' . $pct . '%'])></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="table-wrap" style="margin-top: 1.15rem;">
            <table>
                <caption class="sr-only">Tallied results by candidate</caption>
                <thead>
                    <tr>
                        <th scope="col">Candidate</th>
                        <th scope="col">Department</th>
                        <th scope="col">Votes</th>
                        <th scope="col">Share</th>
                        <th scope="col">Standing</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($results['rows'] as $row)
                        <tr>
                            <td><strong>{{ $row['candidate']->name }}</strong></td>
                            <td>{{ $row['candidate']->department ?? '—' }}</td>
                            <td>{{ $row['votes'] }}</td>
                            <td>{{ number_format($row['percentage'], 1) }}%</td>
                            <td>
                                @if($row['is_leader'])
                                    {{ $results['is_tie'] ? 'Tied for 1st' : '1st Place' }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
