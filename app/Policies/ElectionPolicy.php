<?php

namespace App\Policies;

use App\Models\Election;
use App\Models\User;

class ElectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Election $election): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Title, description and schedule are fixed once voting starts. */
    public function update(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->isEditable();
    }

    public function delete(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->isEditable() && ! $election->ballots()->exists();
    }

    /** Schedule / Open now / Close now / Publish results. */
    public function changeStatus(User $user, Election $election): bool
    {
        return $user->isAdmin();
    }

    /** Live tally with vote counts: admin only, at any status. */
    public function viewTally(User $user, Election $election): bool
    {
        return $user->isAdmin();
    }

    public function vote(User $user, Election $election): bool
    {
        return $user->isStudent()
            && $user->is_active
            && $election->isVotingOpen()
            && ! $user->hasVotedIn($election);
    }

    /** Students see counts only after the admin publishes. */
    public function viewResults(User $user, Election $election): bool
    {
        return $election->isPublished() || $user->isAdmin();
    }
}
