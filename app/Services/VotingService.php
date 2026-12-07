<?php

namespace App\Services;

use App\Exceptions\VoteRejectedException;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class VotingService
{
    public function castVote(Election $election, Candidate $candidate, User $user): void
    {
        if (! $user->isVoter()) {
            throw new VoteRejectedException('Only eligible voter accounts can cast a ballot.');
        }

        if (! $user->isApproved()) {
            throw new VoteRejectedException('Your voter account is pending administrator approval.');
        }

        DB::transaction(function () use ($election, $candidate, $user): void {
            $lockedElection = Election::query()
                ->whereKey($election->id)
                ->sharedLock()
                ->firstOrFail();

            if ($lockedElection->effectiveStatus() !== 'open') {
                throw new VoteRejectedException('Voting is not currently open for this election.');
            }

            $participation = ElectionVoter::query()
                ->where('election_id', $lockedElection->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $participation) {
                throw new VoteRejectedException('You are not eligible to vote in this election.');
            }

            if ($participation->has_voted) {
                throw new VoteRejectedException('You have already voted in this election.');
            }

            $candidateExists = Candidate::query()
                ->where('id', $candidate->id)
                ->where('election_id', $lockedElection->id)
                ->exists();

            if (! $candidateExists) {
                throw new VoteRejectedException('The selected candidate is invalid for this election.');
            }

            $updated = ElectionVoter::query()
                ->whereKey($participation->id)
                ->where('has_voted', false)
                ->update([
                    'has_voted' => true,
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                throw new VoteRejectedException('You have already voted in this election.');
            }

            Ballot::query()->create([
                'election_id' => $lockedElection->id,
                'candidate_id' => $candidate->id,
            ]);
        });
    }
}
