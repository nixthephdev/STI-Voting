<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\Election;
use App\Models\Partylist;
use App\Models\Position;
use App\Models\User;

/**
 * Shared policy for Position, Candidate and Partylist: admins may change them
 * only while the election is still draft or scheduled (never once it is open).
 */
class ElectionContentPolicy
{
    public function create(User $user, Election $election): bool
    {
        return $user->isAdmin() && $election->isEditable();
    }

    public function update(User $user, Position|Candidate|Partylist $model): bool
    {
        return $user->isAdmin() && $model->election->isEditable();
    }

    public function delete(User $user, Position|Candidate|Partylist $model): bool
    {
        return $this->update($user, $model);
    }
}
