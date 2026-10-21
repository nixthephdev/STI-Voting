<?php

namespace App\Livewire\Admin\Students;

use App\Actions\ImportStudents;
use App\Enums\ElectionStatus;
use App\Models\AuditLog;
use App\Models\Election;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Students')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $course = '';

    #[Url(except: '')]
    public string $year = '';

    #[Url(except: '')]
    public string $voted = ''; // '', 'yes', 'no'

    #[Url]
    public ?int $electionId = null;

    public bool $showImport = false;

    public $csv = null;

    public ?array $importResult = null;

    /** Shown once after a reset, then discarded. */
    public ?array $resetResult = null;

    public function mount(): void
    {
        $this->electionId ??= Election::where('status', ElectionStatus::Open)->value('id')
            ?? Election::latest('starts_at')->value('id');
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'course', 'year', 'voted', 'electionId'])) {
            $this->resetPage();
        }
    }

    public function toggleActive(User $user): void
    {
        $this->authorize('admin');
        abort_unless($user->isStudent(), 403);

        $user->update(['is_active' => ! $user->is_active]);
        AuditLog::record($user->is_active ? 'student.activated' : 'student.deactivated', $user);
        $this->dispatch('notify', message: "{$user->name} is now ".($user->is_active ? 'active' : 'deactivated').'.');
    }

    public function resetPassword(User $user): void
    {
        $this->authorize('admin');
        abort_unless($user->isStudent(), 403);

        $password = Str::password(10, symbols: false);
        $user->update(['password' => Hash::make($password), 'must_change_password' => true]);
        AuditLog::record('student.password_reset', $user);

        $this->resetResult = ['name' => $user->name, 'student_id' => $user->student_id, 'password' => $password];
    }

    public function import(ImportStudents $importer): void
    {
        $this->authorize('admin');
        $this->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $result = $importer->handle($this->csv->getRealPath());
        $this->csv = null;

        // Temp passwords are kept encrypted in the cache only long enough to download them.
        $token = null;
        if ($result['created']) {
            $token = Str::random(40);
            Cache::put("credentials:{$token}", encrypt($result['created']), now()->addMinutes(30));
        }

        $this->importResult = [
            'created' => count($result['created']),
            'errors' => $result['errors'],
            'token' => $token,
        ];
    }

    public function closeImport(): void
    {
        $this->reset('showImport', 'csv', 'importResult');
        $this->resetValidation();
    }

    public function render()
    {
        $students = User::students()
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('student_id', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")))
            ->when($this->course, fn ($q) => $q->where('course', $this->course))
            ->when($this->year, fn ($q) => $q->where('year_level', $this->year))
            ->when($this->electionId && $this->voted === 'yes', fn ($q) => $q->whereHas('electionVotes', fn ($q) => $q->where('election_id', $this->electionId)))
            ->when($this->electionId && $this->voted === 'no', fn ($q) => $q->whereDoesntHave('electionVotes', fn ($q) => $q->where('election_id', $this->electionId)))
            ->withExists(['electionVotes as has_voted' => fn ($q) => $q->where('election_id', $this->electionId)])
            ->orderBy('name')
            ->paginate(25);

        return view('livewire.admin.students.index', [
            'students' => $students,
            'elections' => Election::latest('starts_at')->get(['id', 'title']),
        ]);
    }
}
