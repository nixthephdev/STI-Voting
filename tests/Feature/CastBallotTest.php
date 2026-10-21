<?php

use App\Actions\CastBallot;
use App\Models\Ballot;
use App\Models\BallotVote;
use App\Models\Candidate;
use App\Models\ElectionVoter;
use App\Models\Position;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

function cast(User $user, $election, array $selections): Ballot
{
    return app(CastBallot::class)->handle($user, $election, $selections);
}

function expectBallotError(callable $fn, string $contains): void
{
    try {
        $fn();
    } catch (ValidationException $e) {
        expect(collect($e->errors())->flatten()->implode(' '))->toContain($contains);

        return;
    }
    test()->fail('Expected a ValidationException');
}

it('records a ballot, its votes and the voter', function () {
    [$election, $president, $senators] = electionWithBallot();
    $student = User::factory()->create();

    $ballot = cast($student, $election, validSelections($president, $senators));

    expect($ballot->receipt_code)->toHaveLength(10)
        ->and($ballot->votes)->toHaveCount(3)
        ->and($student->hasVotedIn($election))->toBeTrue();
});

it('does not let a student vote twice (sequential)', function () {
    [$election, $president, $senators] = electionWithBallot();
    $student = User::factory()->create();

    cast($student, $election, validSelections($president, $senators));

    expectBallotError(fn () => cast($student, $election, validSelections($president, $senators)), 'You have already voted.');
    expect(Ballot::count())->toBe(1)->and(ElectionVoter::count())->toBe(1);
});

it('does not let a student vote twice (simulated race: two submissions from two tabs)', function () {
    [$election, $president, $senators] = electionWithBallot();
    $student = User::factory()->create();

    // Both tabs load the ballot while the student has not voted yet...
    expect($student->hasVotedIn($election))->toBeFalse();
    $tabA = fn () => cast($student, $election, validSelections($president, $senators));
    $tabB = fn () => cast($student, $election, [
        $president->id => [$president->candidates()->latest('id')->first()->id],
        $senators->id => [],
    ]);

    // ...then both submit. The action has no read-then-write check; the unique index decides.
    $tabA();
    expectBallotError($tabB, 'You have already voted.');

    expect(Ballot::count())->toBe(1)
        ->and(BallotVote::count())->toBe(3)
        ->and(ElectionVoter::count())->toBe(1);
});

it('has a database unique index as the final double-vote guard', function () {
    [$election] = electionWithBallot();
    $student = User::factory()->create();
    $row = ['election_id' => $election->id, 'user_id' => $student->id, 'voted_at' => now()];

    ElectionVoter::create($row);
    ElectionVoter::create($row);
})->throws(UniqueConstraintViolationException::class);

it('rejects votes before starts_at', function () {
    [$election, $president, $senators] = electionWithBallot();
    $election->update(['starts_at' => now()->addHour(), 'ends_at' => now()->addDay()]);

    expectBallotError(fn () => cast(User::factory()->create(), $election, validSelections($president, $senators)), 'not open');
    expect(Ballot::count())->toBe(0);
});

it('rejects votes after ends_at', function () {
    [$election, $president, $senators] = electionWithBallot();
    $election->update(['starts_at' => now()->subDay(), 'ends_at' => now()->subMinute()]);

    expectBallotError(fn () => cast(User::factory()->create(), $election, validSelections($president, $senators)), 'not open');
    expect(Ballot::count())->toBe(0);
});

it('rejects votes when the status is not open, even inside the time window', function (string $state) {
    [$election, $president, $senators] = electionWithBallot($state);
    $election->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);

    expectBallotError(fn () => cast(User::factory()->create(), $election, validSelections($president, $senators)), 'not open');
})->with(['scheduled', 'closed', 'published']);

it('rejects a candidate from another position', function () {
    [$election, $president, $senators] = electionWithBallot();

    expectBallotError(fn () => cast(User::factory()->create(), $election, [
        $president->id => [$senators->candidates()->first()->id],
        $senators->id => [],
    ]), 'Invalid candidate');
    expect(Ballot::count())->toBe(0);
});

it('rejects a candidate from another election', function () {
    [$election, $president, $senators] = electionWithBallot();
    [, $otherPresident] = electionWithBallot();

    expectBallotError(fn () => cast(User::factory()->create(), $election, [
        $president->id => [$otherPresident->candidates()->first()->id],
        $senators->id => [],
    ]), 'Invalid candidate');
});

it('rejects a position from another election', function () {
    [$election, $president, $senators] = electionWithBallot();
    [, $otherPresident] = electionWithBallot();

    expectBallotError(fn () => cast(User::factory()->create(), $election, validSelections($president, $senators) + [
        $otherPresident->id => [$otherPresident->candidates()->first()->id],
    ]), 'not part of this election');
});

it('enforces max_selections', function () {
    [$election, $president, $senators] = electionWithBallot();

    expectBallotError(fn () => cast(User::factory()->create(), $election, [
        $president->id => [$president->candidates()->first()->id],
        $senators->id => $senators->candidates()->pluck('id')->all(), // 3 > max 2
    ]), 'at most 2');

    expectBallotError(fn () => cast(User::factory()->create(), $election, [
        $president->id => $president->candidates()->pluck('id')->all(), // 2 > max 1
        $senators->id => [],
    ]), 'at most 1');

    expect(Ballot::count())->toBe(0);
});

it('records abstain as a null candidate when allowed', function () {
    [$election, $president, $senators] = electionWithBallot();

    $ballot = cast(User::factory()->create(), $election, [$president->id => [], $senators->id => []]);

    expect($ballot->votes()->whereNull('candidate_id')->count())->toBe(2);
});

it('requires a choice when abstain is not allowed or the position is skipped', function () {
    [$election, $president, $senators] = electionWithBallot();
    $president->update(['allow_abstain' => false]);

    expectBallotError(fn () => cast(User::factory()->create(), $election, [$president->id => [], $senators->id => []]), 'Please make a choice for President');
    expectBallotError(fn () => cast(User::factory()->create(), $election, [$president->id => [$president->candidates()->first()->id]]), 'Please make a choice for Senator');
});

it('does not let admins or deactivated students vote', function () {
    [$election, $president, $senators] = electionWithBallot();

    expect(fn () => cast(User::factory()->admin()->create(), $election, validSelections($president, $senators)))->toThrow(AuthorizationException::class);
    expect(fn () => cast(User::factory()->inactive()->create(), $election, validSelections($president, $senators)))->toThrow(AuthorizationException::class);
});

it('stores ballots with no reference to the user', function () {
    [$election, $president, $senators] = electionWithBallot();
    $student = User::factory()->create();

    $ballot = cast($student, $election, validSelections($president, $senators));

    foreach (['ballots', 'ballot_votes'] as $table) {
        expect(Schema::getColumnListing($table))->not->toContain('user_id');
    }
    expect($ballot->fresh()->toArray())->not->toHaveKey('user_id')
        ->and(json_encode($ballot->fresh()->load('votes')))->not->toContain((string) $student->student_id);

    // The audit log says THAT they voted, never for whom.
    $log = \App\Models\AuditLog::where('action', 'ballot.cast')->sole();
    expect($log->meta)->toBeNull();
});
