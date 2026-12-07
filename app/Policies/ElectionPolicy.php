<?php

namespace App\Policies;

use App\Models\Election;
use App\Models\User;

class ElectionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Election $election): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $election->effectiveStatus() !== 'draft'
            && $election->electionVoters()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->canEditSettingsOrCandidates();
    }

    public function open(User $user, Election $election): bool
    {
        return $user->isAdmin()
            && in_array($election->effectiveStatus(), ['draft', 'scheduled'], true);
    }

    public function close(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->canClose();
    }

    public function releaseResults(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->canReleaseResults();
    }

    public function manageVoters(User $user, Election $election): bool
    {
        return $user->isAdmin();
    }

    public function vote(User $user, Election $election): bool
    {
        if (! $user->isVoter() || ! $user->isApproved() || $election->effectiveStatus() !== 'open') {
            return false;
        }

        return $election->electionVoters()
            ->where('user_id', $user->id)
            ->where('has_voted', false)
            ->exists();
    }

    public function viewResults(User $user, Election $election): bool
    {
        if (! $this->view($user, $election)) {
            return false;
        }

        return $election->canViewResults($user);
    }
}
