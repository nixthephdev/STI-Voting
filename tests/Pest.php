<?php

use App\Models\Candidate;
use App\Models\Election;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * An election with President (2 candidates) and Senators (3 candidates, pick up to 2).
 *
 * @return array{0: Election, 1: Position, 2: Position}
 */
function electionWithBallot(string $state = 'open'): array
{
    $election = Election::factory()->{$state}()->create();
    $president = Position::factory()->for($election)->create(['name' => 'President', 'sort_order' => 0]);
    $senators = Position::factory()->for($election)->create(['name' => 'Senator', 'sort_order' => 1, 'max_selections' => 2]);
    Candidate::factory()->count(2)->for($president)->create();
    Candidate::factory()->count(3)->for($senators)->create();

    return [$election, $president, $senators];
}

/** A complete, valid set of selections for electionWithBallot(). */
function validSelections(Position $president, Position $senators): array
{
    return [
        $president->id => [$president->candidates()->first()->id],
        $senators->id => $senators->candidates()->take(2)->pluck('id')->all(),
    ];
}
