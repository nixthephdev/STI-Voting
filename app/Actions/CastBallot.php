<?php

namespace App\Actions;

use App\Models\AuditLog;
use App\Models\Ballot;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CastBallot
{
    public const ALREADY_VOTED = 'You have already voted.';

    /**
     * @param  array<int, array<int>|int|null>  $selections  position_id => candidate id(s); empty = abstain
     *
     * @throws ValidationException|AuthorizationException
     */
    public function handle(User $user, Election $election, array $selections, ?string $ip = null, ?string $userAgent = null): Ballot
    {
        if (! $user->isStudent() || ! $user->is_active) {
            throw new AuthorizationException('Only active students can vote.');
        }

        $rows = $this->validatedVotes($election, $selections);

        try {
            return DB::transaction(function () use ($user, $election, $rows, $ip, $userAgent) {
                // Shared lock: many ballots can go in at once, but "Close now" waits until they finish.
                $current = Election::whereKey($election->id)->sharedLock()->firstOrFail();

                if (! $current->isVotingOpen()) {
                    throw ValidationException::withMessages(['ballot' => 'This election is not open for voting.']);
                }

                // Inserted first: the unique (election_id, user_id) index is the final guard
                // against double-clicks and two open tabs.
                ElectionVoter::create([
                    'election_id' => $election->id,
                    'user_id' => $user->id,
                    'voted_at' => now(),
                    'ip_address' => $ip,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                ]);

                $ballot = Ballot::create([
                    'election_id' => $election->id,
                    'receipt_code' => Ballot::newReceiptCode(),
                    'submitted_at' => now(),
                ]);
                $ballot->votes()->createMany($rows);

                // Logs THAT the student voted. Never the choices.
                AuditLog::record('ballot.cast', $election);

                return $ballot;
            });
        } catch (UniqueConstraintViolationException $e) {
            if (ElectionVoter::where('election_id', $election->id)->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['ballot' => self::ALREADY_VOTED]);
            }

            throw $e; // receipt code collision: astronomically rare, let it surface
        }
    }

    /**
     * Server-side ballot validation: every position answered, max_selections respected,
     * and every candidate belongs to that position AND this election.
     *
     * @return list<array{position_id:int, candidate_id:int|null}>
     */
    public function validatedVotes(Election $election, array $selections): array
    {
        $positions = $election->positions()->with('candidates:id,position_id,election_id')->get()->keyBy('id');

        if ($positions->isEmpty()) {
            throw ValidationException::withMessages(['ballot' => 'This election has no positions.']);
        }

        $unknown = array_diff(array_map('intval', array_keys($selections)), $positions->keys()->all());
        if ($unknown) {
            throw ValidationException::withMessages(['ballot' => 'Your ballot contains a position that is not part of this election.']);
        }

        $rows = [];
        $errors = [];

        foreach ($positions as $position) {
            $chosen = array_values(array_unique(array_map('intval', array_filter((array) ($selections[$position->id] ?? []), fn ($v) => $v !== null && $v !== ''))));

            if ($chosen === []) {
                if (! array_key_exists($position->id, $selections) || ! $position->allow_abstain) {
                    $errors["selections.{$position->id}"] = "Please make a choice for {$position->name}.";

                    continue;
                }
                $rows[] = ['position_id' => $position->id, 'candidate_id' => null];

                continue;
            }

            if (count($chosen) > $position->max_selections) {
                $errors["selections.{$position->id}"] = "You can choose at most {$position->max_selections} for {$position->name}.";

                continue;
            }

            $valid = $position->candidates->where('election_id', $election->id)->pluck('id')->all();
            if (array_diff($chosen, $valid)) {
                $errors["selections.{$position->id}"] = "Invalid candidate selected for {$position->name}.";

                continue;
            }

            foreach ($chosen as $candidateId) {
                $rows[] = ['position_id' => $position->id, 'candidate_id' => $candidateId];
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }
}
