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
    public const VISIBILITY_ALWAYS = 'always';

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
            self::VISIBILITY_AFTER_CLOSE => 'Automatically after election closes',
            self::VISIBILITY_MANUAL_AFTER_CLOSE => 'Hidden until admin releases after closing',
            self::VISIBILITY_ALWAYS => 'Live during active election and after close',
        ];
    }

    public static function formatIst(?CarbonInterface $timestamp): string
    {
        if (! $timestamp) {
            return '—';
        }

        return $timestamp->copy()->timezone('Asia/Kolkata')->format('M d, Y · h:i A') . ' IST';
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
            && $this->result_visibility === self::VISIBILITY_MANUAL_AFTER_CLOSE
            && $this->results_released_at === null;
    }

    public function hasUserVoted(User $user): bool
    {
        return $this->electionVoters()
            ->where('user_id', $user->id)
            ->where('has_voted', true)
            ->exists();
    }

    public function canViewResults(?User $user): bool
    {
        $effective = $this->effectiveStatus();

        if ($effective === 'draft') {
            return false;
        }

        return match ($this->result_visibility) {
            self::VISIBILITY_ALWAYS => true,
            self::VISIBILITY_AFTER_CLOSE => $effective === 'closed',
            self::VISIBILITY_MANUAL_AFTER_CLOSE => $effective === 'closed' && $this->results_released_at !== null,
            default => false,
        };
    }

    public function visibilityLabel(): string
    {
        return self::visibilityOptions()[$this->result_visibility] ?? 'Automatically after election closes';
    }

    public function talliedResults(): array
    {
        $candidates = $this->candidates()
            ->withCount('ballots')
            ->get()
            ->sortByDesc('ballots_count')
            ->values();

        $totalVotes = $candidates->sum('ballots_count');

        $rows = $candidates->map(function (Candidate $candidate) use ($totalVotes): array {
            $votes = (int) $candidate->ballots_count;
            $percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0.0;

            return [
                'candidate' => $candidate,
                'votes' => $votes,
                'percentage' => $percentage,
            ];
        });

        return [
            'total_votes' => $totalVotes,
            'rows' => $rows,
        ];
    }
}
