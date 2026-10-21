<?php

namespace App\Services;

use App\Models\BallotVote;
use App\Models\Election;
use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Vote totals for one election. Used by the admin live tally, the published
 * results page and the PDF report. Callers must check `viewTally` / `viewResults` first.
 */
class ElectionResults
{
    /**
     * @return array{
     *   positions: Collection<int, array{position: Position, rows: Collection, abstain: int, tie: bool}>,
     *   ballots: int, voters: int, eligible: int, turnout: float
     * }
     */
    public function for(Election $election): array
    {
        $positions = $election->positions()->with('candidates.partylist')->get();

        $counts = BallotVote::query()
            ->whereIn('position_id', $positions->pluck('id'))
            ->selectRaw('position_id, candidate_id, COUNT(*) as votes')
            ->groupBy('position_id', 'candidate_id')
            ->get()
            ->groupBy('position_id');

        $ballots = $election->ballots()->count();
        $voters = $election->voters()->count();
        $eligible = max(User::students()->where('is_active', true)->count(), $voters);

        return [
            'positions' => $positions->map(function ($position) use ($counts, $ballots) {
                $byCandidate = ($counts[$position->id] ?? collect())->pluck('votes', 'candidate_id');

                $rows = $position->candidates
                    ->map(fn ($c) => [
                        'candidate' => $c,
                        'votes' => $votes = (int) ($byCandidate[$c->id] ?? 0),
                        'percent' => $ballots ? round($votes / $ballots * 100, 1) : 0.0,
                        'winner' => false,
                    ])
                    ->sortByDesc('votes')
                    ->values();

                // Winners: top `max_selections` with at least one vote. A tie at the cut-off is flagged, not resolved.
                $seats = $position->max_selections;
                $cutoff = $rows[$seats - 1]['votes'] ?? 0;
                $tie = $cutoff > 0 && ($rows[$seats]['votes'] ?? -1) === $cutoff;
                $rows = $rows->map(fn ($r, $i) => ['winner' => $i < $seats && $r['votes'] > 0 && ! ($tie && $r['votes'] === $cutoff)] + $r);

                return [
                    'position' => $position,
                    'rows' => $rows,
                    'abstain' => (int) ($byCandidate[''] ?? 0),
                    'tie' => $tie,
                ];
            }),
            'ballots' => $ballots,
            'voters' => $voters,
            'eligible' => $eligible,
            'turnout' => $eligible ? round($voters / $eligible * 100, 1) : 0.0,
        ];
    }

    /**
     * Turnout of active students grouped by course and/or year level. Counts only, never choices.
     *
     * @param  list<'course'|'year_level'>  $groups
     * @return Collection<int, object{course?: string, year_level?: int, registered: int, voted: int, turnout: float}>
     */
    public function turnoutBy(Election $election, array $groups): Collection
    {
        $columns = array_map(fn ($c) => "users.{$c}", $groups);

        return User::students()
            ->where('users.is_active', true)
            ->leftJoin('election_voters', fn ($j) => $j->on('election_voters.user_id', '=', 'users.id')->where('election_voters.election_id', $election->id))
            ->select($columns)
            ->selectRaw('COUNT(users.id) as registered, COUNT(election_voters.id) as voted')
            ->groupBy($columns)
            ->orderBy($columns[0])
            ->when(count($columns) > 1, fn ($q) => $q->orderBy($columns[1]))
            ->toBase()
            ->get()
            ->map(function ($row) {
                $row->registered = (int) $row->registered;
                $row->voted = (int) $row->voted;
                $row->turnout = $row->registered ? round($row->voted / $row->registered * 100, 1) : 0.0;

                return $row;
            });
    }
}
