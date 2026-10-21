<?php

use App\Livewire\Student\Ballot as BallotPage;
use App\Livewire\Student\Dashboard;
use App\Models\Ballot;
use App\Models\ElectionVoter;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->student = User::factory()->create();
    [$this->election, $this->president, $this->senators] = electionWithBallot();
});

it('shows open elections with a vote button, then a Voted badge', function () {
    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertOk()->assertSee($this->election->title)->assertSee('Vote now');

    app(App\Actions\CastBallot::class)->handle($this->student, $this->election, validSelections($this->president, $this->senators));

    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertSee('Voted')->assertDontSee('Vote now');
});

it('goes ballot → review → submit → receipt', function () {
    $test = Livewire::actingAs($this->student)->test(BallotPage::class, ['election' => $this->election])
        ->assertSee('President')
        ->call('review', validSelections($this->president, $this->senators))
        ->assertHasNoErrors()
        ->assertSet('step', 'review')
        ->assertSee('Review your ballot')
        ->call('back')->assertSet('step', 'ballot')
        ->call('review', validSelections($this->president, $this->senators))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('step', 'done');

    $receipt = $test->get('receipt');
    expect($receipt)->toHaveLength(10)
        ->and(Ballot::where('receipt_code', $receipt)->exists())->toBeTrue()
        ->and($this->student->hasVotedIn($this->election))->toBeTrue();
    $test->assertSee($receipt);

    // The receipt is never written to the session (that would link student → ballot).
    expect(json_encode(session()->all()))->not->toContain($receipt);
});

it('shows "You have already voted." when two tabs both submit', function () {
    $tabA = Livewire::actingAs($this->student)->test(BallotPage::class, ['election' => $this->election])
        ->call('review', validSelections($this->president, $this->senators));
    $tabB = Livewire::actingAs($this->student)->test(BallotPage::class, ['election' => $this->election])
        ->call('review', validSelections($this->president, $this->senators));

    $tabA->call('submit')->assertSet('step', 'done');
    $tabB->call('submit')
        ->assertHasErrors('ballot')
        ->assertSet('alreadyVoted', true)
        ->assertSee('You have already voted.');

    expect(Ballot::count())->toBe(1)->and(ElectionVoter::count())->toBe(1);
});

it('ignores a double-click on submit', function () {
    Livewire::actingAs($this->student)->test(BallotPage::class, ['election' => $this->election])
        ->call('review', validSelections($this->president, $this->senators))
        ->call('submit')
        ->call('submit')
        ->assertHasNoErrors();

    expect(Ballot::count())->toBe(1);
});

it('redirects to the dashboard if the student already voted', function () {
    app(App\Actions\CastBallot::class)->handle($this->student, $this->election, validSelections($this->president, $this->senators));

    $this->actingAs($this->student)->get(route('ballot', $this->election))->assertRedirect(route('dashboard'));
});

it('refuses the ballot page before starts_at and after ends_at', function () {
    $this->election->update(['starts_at' => now()->addHour()]);
    $this->actingAs($this->student)->get(route('ballot', $this->election))->assertForbidden();

    $this->election->update(['starts_at' => now()->subDay(), 'ends_at' => now()->subMinute()]);
    $this->actingAs($this->student)->get(route('ballot', $this->election))->assertForbidden();
});

it('rejects tampered selections at review', function () {
    Livewire::actingAs($this->student)->test(BallotPage::class, ['election' => $this->election])
        ->call('review', [
            $this->president->id => [$this->senators->candidates()->first()->id],
            $this->senators->id => [],
        ])
        ->assertHasErrors("selections.{$this->president->id}")
        ->assertSet('step', 'ballot');
});

it('rejects a submit if the election closed after review', function () {
    $test = Livewire::actingAs($this->student)->test(BallotPage::class, ['election' => $this->election])
        ->call('review', validSelections($this->president, $this->senators));

    $this->election->update(['ends_at' => now()->subSecond()]);

    $test->call('submit')->assertHasErrors('ballot');
    expect(Ballot::count())->toBe(0);
});

it('hides results from students until published', function (string $state, int $status) {
    [$election, $president, $senators] = electionWithBallot('open');
    app(App\Actions\CastBallot::class)->handle(User::factory()->create(), $election, validSelections($president, $senators));
    $election->update(['status' => $state]);

    $this->actingAs($this->student)->get(route('results', $election))->assertStatus($status);
})->with([
    'open' => ['open', 403],
    'closed' => ['closed', 403],
    'published' => ['published', 200],
]);

it('shows vote counts once published', function () {
    $voter = User::factory()->create();
    app(App\Actions\CastBallot::class)->handle($voter, $this->election, validSelections($this->president, $this->senators));
    $this->election->update(['status' => 'published', 'results_published_at' => now()]);

    $winner = $this->president->candidates()->first();
    $this->actingAs($this->student)->get(route('results', $this->election))
        ->assertOk()->assertSee($winner->name)->assertSee('Winner')->assertSee('100%');
});

it('never puts vote totals in student-facing pages before publishing', function () {
    app(App\Actions\CastBallot::class)->handle(User::factory()->create(), $this->election, validSelections($this->president, $this->senators));

    foreach ([route('dashboard'), route('ballot', $this->election)] as $url) {
        $html = $this->actingAs($this->student)->get($url)->getContent();
        expect($html)->not->toMatch('/votes?_count|"votes"|ballot_votes/i');
    }
});

it('verifies a receipt code without revealing choices', function () {
    $ballot = app(App\Actions\CastBallot::class)->handle($this->student, $this->election, validSelections($this->president, $this->senators));
    $candidateName = $this->president->candidates()->first()->name;

    Livewire::actingAs($this->student)->test(Dashboard::class)
        ->set('receiptCode', strtolower($ballot->receipt_code))
        ->call('verifyReceipt')
        ->assertSee('Ballot found and counted')
        ->assertDontSee($candidateName)
        ->set('receiptCode', 'ZZZZZZZZZZ')
        ->call('verifyReceipt')
        ->assertSee('No ballot matches');
});
