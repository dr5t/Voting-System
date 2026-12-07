<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'description',
    'rules',
    'starts_at',
    'ends_at',
    'status',
    'result_visibility',
    'created_by',
    'closed_at',
    'results_released_at',
])]
class Election extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    public const VISIBILITY_AFTER_CLOSE = 'after_close';
    public const VISIBILITY_MANUAL_AFTER_CLOSE = 'manual_after_close';

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'closed_at' => 'datetime',
            'results_released_at' => 'datetime',
        ];
    }

    public static function visibilityOptions(): array
    {
        return [
            self::VISIBILITY_MANUAL_AFTER_CLOSE => 'Hidden until admin releases after closing',
            self::VISIBILITY_AFTER_CLOSE => 'Release when admin closes election',
        ];
    }

    public static function formatIst(?CarbonInterface $timestamp): string
    {
        if (! $timestamp) {
            return '—';
        }

        return $timestamp->copy()->timezone('Asia/Kolkata')->format('M d, Y · h:i A').' IST';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class)->orderBy('display_order')->orderBy('id');
    }

    public function electionVoters(): HasMany
    {
        return $this->hasMany(ElectionVoter::class);
    }

    public function voters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'election_voters')
            ->withPivot('has_voted')
            ->withTimestamps();
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class)->latest('published_at')->latest('id');
    }

    public function effectiveStatus(): string
    {
        if ($this->status === self::STATUS_DRAFT) {
            return 'draft';
        }

        if ($this->status === self::STATUS_CLOSED || $this->closed_at !== null || now()->gt($this->ends_at)) {
            return 'closed';
        }

        if (now()->lt($this->starts_at)) {
            return 'scheduled';
        }

        return 'open';
    }

    public function statusLabel(): string
    {
        return ucfirst($this->effectiveStatus());
    }

    public function hasVotingStarted(): bool
    {
        if (in_array($this->effectiveStatus(), ['open', 'closed'], true)) {
            return true;
        }

        return $this->ballots_count !== null
            ? $this->ballots_count > 0
            : $this->ballots()->exists();
    }

    public function canEditSettingsOrCandidates(): bool
    {
        return ! $this->hasVotingStarted();
    }

    public function canClose(): bool
    {
        return in_array($this->effectiveStatus(), ['scheduled', 'open'], true);
    }

    public function canReleaseResults(): bool
    {
        return $this->effectiveStatus() === 'closed'
            && $this->results_released_at === null;
    }

    public function hasUserVoted(User $user): bool
    {
        return $this->electionVoters()
            ->where('user_id', $user->id)
            ->where('has_voted', true)
            ->exists();
    }

    public function canViewResults(?User $user = null): bool
    {
        return $this->effectiveStatus() === 'closed'
            && $this->results_released_at !== null;
    }

    public function visibilityLabel(): string
    {
        return self::visibilityOptions()[$this->result_visibility] ?? 'Hidden until admin releases after closing';
    }

    public function voterStatusFor(User $user, ?ElectionVoter $participation): array
    {
        if (! $user->isApproved()) {
            return [
                'code' => 'pending_approval',
                'label' => 'Pending account approval',
                'badge' => 'badge-scheduled',
                'can_vote' => false,
                'message' => 'Your voter account is pending administrator approval before you can participate.',
            ];
        }

        if (! $participation) {
            return [
                'code' => 'not_eligible',
                'label' => 'Not eligible / not assigned',
                'badge' => 'badge-closed',
                'can_vote' => false,
                'message' => 'You are not assigned to the eligible voter roll for this election.',
            ];
        }

        if ($participation->has_voted) {
            return [
                'code' => 'participated',
                'label' => 'Participation recorded',
                'badge' => 'badge-open',
                'can_vote' => false,
                'message' => 'Your participation has been recorded. Votes are final and cannot be changed.',
            ];
        }

        return match ($this->effectiveStatus()) {
            'scheduled' => [
                'code' => 'not_started',
                'label' => 'Election has not started',
                'badge' => 'badge-scheduled',
                'can_vote' => false,
                'message' => 'Voting opens on '.self::formatIst($this->starts_at).'.',
            ],
            'open' => [
                'code' => 'open_eligible',
                'label' => 'Open · Ready to vote',
                'badge' => 'badge-open',
                'can_vote' => true,
                'message' => 'This election is open and your account is eligible to cast one ballot.',
            ],
            default => [
                'code' => 'closed',
                'label' => 'Election has closed',
                'badge' => 'badge-closed',
                'can_vote' => false,
                'message' => 'This election has closed and is no longer accepting ballots.',
            ],
        };
    }

    public function talliedResults(): array
    {
        $candidates = $this->candidates()
            ->withCount('ballots')
            ->get()
            ->sortByDesc('ballots_count')
            ->values();

        $totalVotes = (int) $candidates->sum('ballots_count');
        $topVotes = $candidates->isNotEmpty() ? (int) $candidates->max('ballots_count') : 0;
        $topCount = $topVotes > 0
            ? $candidates->filter(fn (Candidate $c) => (int) $c->ballots_count === $topVotes)->count()
            : 0;

        $eligibleCount = $this->election_voters_count !== null
            ? (int) $this->election_voters_count
            : $this->electionVoters()->count();

        $participatedCount = $this->relationLoaded('electionVoters')
            ? $this->electionVoters->where('has_voted', true)->count()
            : $this->electionVoters()->where('has_voted', true)->count();

        $turnoutPercentage = $eligibleCount > 0
            ? round(($participatedCount / $eligibleCount) * 100, 1)
            : null;

        $rows = $candidates->map(function (Candidate $candidate) use ($totalVotes, $topVotes): array {
            $votes = (int) $candidate->ballots_count;
            $percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0.0;

            return [
                'candidate' => $candidate,
                'votes' => $votes,
                'percentage' => $percentage,
                'is_leader' => $topVotes > 0 && $votes === $topVotes,
            ];
        });

        return [
            'total_votes' => $totalVotes,
            'top_votes' => $topVotes,
            'is_tie' => $topCount > 1,
            'eligible_count' => $eligibleCount,
            'participated_count' => $participatedCount,
            'turnout_percentage' => $turnoutPercentage,
            'rows' => $rows,
        ];
    }

    public function healthChecks(): array
    {
        $effective = $this->effectiveStatus();
        $candidateCount = $this->candidates_count ?? $this->candidates->count();
        $eligibleCount = $this->election_voters_count ?? $this->electionVoters->count();
        $participatedCount = $this->relationLoaded('electionVoters')
            ? $this->electionVoters->where('has_voted', true)->count()
            : $this->electionVoters()->where('has_voted', true)->count();

        $windowValid = $this->ends_at && $this->starts_at && $this->ends_at->gt($this->starts_at);
        $warnings = [];

        if (! $windowValid) {
            $warnings[] = 'End time must be after start time.';
        }

        if ($effective === 'draft' && $this->starts_at && now()->gt($this->starts_at)) {
            $warnings[] = 'Start time is already in the past while election is still in Draft.';
        }

        if ($candidateCount === 0) {
            $warnings[] = 'No candidates are added yet.';
        } elseif ($candidateCount === 1 && $effective !== 'closed') {
            $warnings[] = 'Only one candidate is configured.';
        }

        if ($eligibleCount === 0) {
            $warnings[] = 'No eligible voters are assigned to this election.';
        }

        if ($effective === 'closed' && $this->results_released_at === null) {
            $warnings[] = 'Election has closed and results have not been released yet.';
        }

        return [
            'status' => ucfirst($effective),
            'window_valid' => $windowValid,
            'candidates_count' => $candidateCount,
            'eligible_count' => $eligibleCount,
            'participated_count' => $participatedCount,
            'results_released' => $this->results_released_at !== null,
            'warnings' => $warnings,
        ];
    }
}
