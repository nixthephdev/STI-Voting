<?php

use App\Actions\CastBallot;
use App\Livewire\Admin\Students\Index;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function csvUpload(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('students.csv', $content);
}

it('imports students from CSV with temporary passwords and a credentials sheet', function () {
    User::factory()->create(['student_id' => '02000999999']);

    $csv = "student_id,name,course,year_level,section,email\n"
        ."02000123456,Juan Dela Cruz,bsit,1,BSIT101,juan@example.com\n"
        ."02000123457,Maria Santos,BSCS,2,BSCS201,\n"
        ."02000999999,Already Here,BSIT,1,A,\n"
        ."02000123458,Bad Course,BSXX,1,A,\n"
        ."02000123456,Duplicate Row,BSIT,1,A,\n";

    $test = Livewire::actingAs($this->admin)->test(Index::class)
        ->set('showImport', true)
        ->set('csv', csvUpload($csv))
        ->call('import')
        ->assertHasNoErrors();

    $result = $test->get('importResult');
    expect($result['created'])->toBe(2)->and($result['errors'])->toHaveCount(3);

    $juan = User::where('student_id', '02000123456')->sole(); // leading zero kept
    expect($juan)->course->toBe('BSIT')->must_change_password->toBeTrue()->email->toBe('juan@example.com');

    // Credentials sheet is downloadable by the admin and contains working passwords.
    $response = $this->actingAs($this->admin)->get(route('admin.students.credentials', $result['token']));
    $response->assertOk();
    $rows = array_map('str_getcsv', array_filter(explode("\n", $response->streamedContent() ?: file_get_contents($response->getFile()->getPathname()))));
    $juanRow = collect($rows)->first(fn ($r) => $r[0] === '02000123456');
    expect(Hash::check($juanRow[2], $juan->password))->toBeTrue();
});

it('rejects non-CSV uploads', function () {
    Livewire::actingAs($this->admin)->test(Index::class)
        ->set('csv', UploadedFile::fake()->image('photo.png'))
        ->call('import')
        ->assertHasErrors('csv');
});

it('deactivates and reactivates a student', function () {
    $student = User::factory()->create();

    Livewire::actingAs($this->admin)->test(Index::class)->call('toggleActive', $student->id);
    expect($student->fresh()->is_active)->toBeFalse();

    // A deactivated student is logged out on their next request.
    $this->actingAs($student->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();

    Livewire::actingAs($this->admin)->test(Index::class)->call('toggleActive', $student->id);
    expect($student->fresh()->is_active)->toBeTrue();
});

it('resets a password and forces a change', function () {
    $student = User::factory()->create();

    $test = Livewire::actingAs($this->admin)->test(Index::class)->call('resetPassword', $student->id);

    $password = $test->get('resetResult')['password'];
    expect(Hash::check($password, $student->fresh()->password))->toBeTrue()
        ->and($student->fresh()->must_change_password)->toBeTrue();
});

it('filters by voted / not voted', function () {
    [$election, $president, $senators] = electionWithBallot();
    $voter = User::factory()->create(['name' => 'Aaron Voter']);
    User::factory()->create(['name' => 'Zed Nonvoter']);
    app(CastBallot::class)->handle($voter, $election, validSelections($president, $senators));

    Livewire::actingAs($this->admin)->test(Index::class)
        ->set('electionId', $election->id)
        ->set('voted', 'yes')->assertSee('Aaron Voter')->assertDontSee('Zed Nonvoter')
        ->set('voted', 'no')->assertSee('Zed Nonvoter')->assertDontSee('Aaron Voter');
});
