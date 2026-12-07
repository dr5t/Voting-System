<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\Election;
use App\Models\User;

class CandidatePolicy
{
    public function create(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->canEditSettingsOrCandidates();
    }

    public function update(User $user, Candidate $candidate): bool
    {
        return $user->isAdmin() && $candidate->election->canEditSettingsOrCandidates();
    }

    public function delete(User $user, Candidate $candidate): bool
    {
        return $user->isAdmin() && $candidate->election->canEditSettingsOrCandidates();
    }
}
