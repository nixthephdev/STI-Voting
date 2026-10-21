<?php

use App\Enums\ElectionStatus;
use App\Livewire\Admin\Elections\Index;
use App\Livewire\Admin\Elections\Show;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('creates an election', function () {
    Livewire::actingAs($this->admin)->test(Index::class)
        ->call('create')
        ->set('form.title', 'SSG Election 2027')
        ->set('form.starts_at', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('form.ends_at', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors();

    expect(Election::sole())->title->toBe('SSG Election 2027')->status->toBe(ElectionStatus::Draft)->created_by->toBe($this->admin->id);
});

it('walks an election through open, close and publish with audit entries', function () {
    [$election] = electionWithBallot('scheduled');
    $test = Livewire::actingAs($this->admin)->test(Index::class);

    $test->call('changeStatus', $election->id, 'open')->assertHasNoErrors();
    expect($election->fresh()->status)->toBe(ElectionStatus::Open);

    $test->call('changeStatus', $election->id, 'close');
    expect($election->fresh()->status)->toBe(ElectionStatus::Closed)
        ->and($election->fresh()->ends_at->lte(now()))->toBeTrue();

    $test->call('changeStatus', $election->id, 'publish');
    expect($election->fresh())->status->toBe(ElectionStatus::Published)->results_published_at->not->toBeNull();

    expect(AuditLog::where('subject_id', $election->id)->pluck('action')->all())
        ->toContain('election.open', 'election.close', 'election.publish');
});

it('refuses invalid status transitions', function () {
    [$election] = electionWithBallot('open');

    Livewire::actingAs($this->admin)->test(Index::class)
        ->call('changeStatus', $election->id, 'publish')
        ->assertHasErrors('status');

    expect($election->fresh()->status)->toBe(ElectionStatus::Open);
});

it('refuses to open an election without candidates', function () {
    $election = Election::factory()->create();
    Position::factory()->for($election)->create();

    Livewire::actingAs($this->admin)->test(Index::class)
        ->call('changeStatus', $election->id, 'open')
        ->assertHasErrors('status');
});

it('syncs statuses on schedule', function () {
    [$due] = electionWithBallot('scheduled');
    $due->update(['starts_at' => now()->subMinute(), 'ends_at' => now()->addDay()]);
    [$ended] = electionWithBallot('open');
    $ended->update(['ends_at' => now()->subMinute()]);
    [$future] = electionWithBallot('scheduled');

    $this->artisan('elections:sync-status')->assertSuccessful();

    expect($due->fresh()->status)->toBe(ElectionStatus::Open)
        ->and($ended->fresh()->status)->toBe(ElectionStatus::Closed)
        ->and($future->fresh()->status)->toBe(ElectionStatus::Scheduled);
});

it('does not let candidates or positions be edited while the election is open', function () {
    [$election, $president] = electionWithBallot('open');
    $candidate = $president->candidates()->first();

    expect($this->admin->can('update', $candidate))->toBeFalse()
        ->and($this->admin->can('delete', $candidate))->toBeFalse()
        ->and($this->admin->can('update', $president))->toBeFalse()
        ->and($this->admin->can('create', [Candidate::class, $election]))->toBeFalse();

    Livewire::actingAs($this->admin)->test(Show::class, ['election' => $election])
        ->assertSee('Ballot locked')
        ->call('editCandidate', $candidate->id)->assertForbidden();

    Livewire::actingAs($this->admin)->test(Show::class, ['election' => $election])
        ->call('deleteCandidate', $candidate->id)->assertForbidden();

    Livewire::actingAs($this->admin)->test(Show::class, ['election' => $election])
        ->call('editPosition', $president->id)->assertForbidden();

    expect(Candidate::find($candidate->id))->not->toBeNull();
});

it('creates a candidate with a resized photo while the election is a draft', function () {
    Storage::fake('public');
    [$election, $president] = electionWithBallot('draft');

    Livewire::actingAs($this->admin)->test(Show::class, ['election' => $election])
        ->call('createCandidate', $president->id)
        ->set('candidate.name', 'Maria Clara')
        ->set('candidate.course', 'BSIT')
        ->set('candidate.year_level', 3)
        ->set('candidate.photo', UploadedFile::fake()->image('maria.jpg', 1200, 800))
        ->call('saveCandidate')
        ->assertHasNoErrors();

    $candidate = Candidate::where('name', 'Maria Clara')->sole();
    Storage::disk('public')->assertExists($candidate->photo_path);
    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($candidate->photo_path));
    expect([$width, $height])->toBe([400, 400]);
});

it('rejects bad photo uploads', function (UploadedFile $file) {
    Storage::fake('public');
    [$election, $president] = electionWithBallot('draft');

    Livewire::actingAs($this->admin)->test(Show::class, ['election' => $election])
        ->call('createCandidate', $president->id)
        ->set('candidate.name', 'X')
        ->set('candidate.photo', $file)
        ->call('saveCandidate')
        ->assertHasErrors('candidate.photo');
})->with([
    'too big' => fn () => UploadedFile::fake()->image('big.jpg')->size(3000),
    'not an image' => fn () => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
    'gif' => fn () => UploadedFile::fake()->image('anim.gif'),
]);

it('reorders positions', function () {
    [$election, $president, $senators] = electionWithBallot('draft');

    Livewire::actingAs($this->admin)->test(Show::class, ['election' => $election])
        ->call('reorderPositions', [$senators->id, $president->id]);

    expect($election->positions()->pluck('id')->all())->toBe([$senators->id, $president->id]);
});

it('blocks students from every admin page', function (string $route) {
    [$election] = electionWithBallot();
    $this->actingAs(User::factory()->create())
        ->get(route($route, ['election' => $election, 'token' => 'x']))
        ->assertForbidden();
})->with(['admin.dashboard', 'admin.elections.index', 'admin.elections.show', 'admin.students.index', 'admin.students.credentials']);
