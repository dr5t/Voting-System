<div class="card">
    <div class="flex-between" style="margin-bottom: 1rem;">
        <h2 style="margin: 0;">Election Results</h2>
        <span class="badge badge-open">Total Ballots Cast: {{ $results['total_votes'] }}</span>
    </div>

    @if($results['rows']->isEmpty())
        <p class="muted" style="margin: 0;">No candidates in this election.</p>
    @else
        @foreach($results['rows'] as $row)
            @php($pct = min(100, max(0, $row['percentage'])))
            <div class="result-row">
                <div class="flex-between">
                    <div>
                        <strong>{{ $row['candidate']->name }}</strong>
                        @if($row['candidate']->department)
                            <span class="muted">({{ $row['candidate']->department }})</span>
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
                    aria-label="{{ $row['candidate']->name }} vote share"
                    aria-valuenow="{{ number_format($pct, 1, '.', '') }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div class="progress-fill" style="width: {{ $pct }}%;"></div>
                </div>
            </div>
        @endforeach
    @endif
</div>
