<?php

use App\Actions\CastBallot;
use App\Livewire\Admin\Settings;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\User;
use App\Services\ElectionResults;
use App\Support\Settings as SiteSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    [$this->election, $this->president, $this->senators] = electionWithBallot();
    $this->winner = $this->president->candidates()->first();

    // 2 BSIT voters for the first president candidate; 1 BSCS student does not vote.
    foreach (User::factory()->count(2)->create(['course' => 'BSIT', 'year_level' => 1]) as $voter) {
        app(CastBallot::class)->handle($voter, $this->election, validSelections($this->president, $this->senators));
    }
    User::factory()->create(['course' => 'BSCS', 'year_level' => 2]);
});

it('shows the admin dashboard with live turnout', function () {
    $this->actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Registered students')
        ->assertSee('66.7%') // 2 of 3 active students
        ->assertSee('Turnout by course')
        ->assertSee('wire:poll.15s', false);
});

it('shows the live tally to admins only, polling every 10 seconds', function () {
    $this->actingAs($this->admin)->get(route('admin.tally', $this->election))
        ->assertOk()->assertSee($this->winner->name)->assertSee('100%')->assertSee('wire:poll.10s', false);

    $this->actingAs(User::factory()->create())->get(route('admin.tally', $this->election))->assertForbidden();
});

it('computes winners and flags ties', function () {
    $loser = $this->president->candidates->last();
    app(CastBallot::class)->handle(User::factory()->create(), $this->election, [
        $this->president->id => [$loser->id],
        $this->senators->id => [],
    ]);

    $result = app(ElectionResults::class)->for($this->election)['positions']->firstWhere('position.id', $this->president->id);
    expect($result['rows'][0])->candidate->id->toBe($this->winner->id)->votes->toBe(2)->winner->toBeTrue()
        ->and($result['rows'][1])->votes->toBe(1)->winner->toBeFalse()
        ->and($result['tie'])->toBeFalse();

    app(CastBallot::class)->handle(User::factory()->create(), $this->election, [$this->president->id => [$loser->id], $this->senators->id => []]);
    $result = app(ElectionResults::class)->for($this->election)['positions']->firstWhere('position.id', $this->president->id);
    expect($result['tie'])->toBeTrue()->and($result['rows']->where('winner', true))->toBeEmpty();
});

it('exports the results PDF only after voting closes', function () {
    $this->actingAs($this->admin)->get(route('admin.reports.results-pdf', $this->election))->assertForbidden();

    $this->election->update(['status' => 'closed']);
    $response = $this->actingAs($this->admin)->get(route('admin.reports.results-pdf', $this->election));
    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

it('exports turnout as CSV', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.reports.turnout-csv', $this->election));
    $response->assertOk();
    $csv = file_get_contents($response->getFile()->getPathname());

    expect($csv)->toContain('"BSIT","1","2","2","100"')
        ->toContain('"BSCS","2","1","0","0"')
        ->toContain('"TOTAL","","3","2","66.7"');
});

it('keeps the audit log free of vote choices', function () {
    $this->actingAs($this->admin)->get(route('admin.audit'))->assertOk()->assertSee('ballot.cast');

    $everything = AuditLog::all()->toJson();
    foreach (Candidate::pluck('name') as $name) {
        expect($everything)->not->toContain($name);
    }
    expect($everything)->not->toContain('password');
});

it('saves branding settings and a logo override', function () {
    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs($this->admin)->test(Settings::class)
        ->set('school_name', 'STI College')
        ->set('campus', 'STI College Legazpi')
        ->set('logo', UploadedFile::fake()->image('logo.png', 800, 300))
        ->call('save')
        ->assertHasNoErrors();

    expect(SiteSettings::get('campus'))->toBe('STI College Legazpi');
    Storage::disk('public')->assertExists(SiteSettings::get('logo_path'));
    expect(SiteSettings::logoUrl())->toContain('branding/');
});

it('blocks students from reports, exports and settings', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route, ['election' => $this->election]))->assertForbidden();
})->with(['admin.reports', 'admin.reports.results-pdf', 'admin.reports.turnout-csv', 'admin.audit', 'admin.settings', 'admin.tally']);
