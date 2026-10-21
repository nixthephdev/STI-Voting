<?php

namespace App\Livewire\Admin\Elections;

use App\Actions\StoreUploadedImage;
use App\Livewire\Forms\CandidateForm;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Partylist;
use App\Models\Position;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Ballot builder: positions, candidates and partylists for one election.
 * Every mutation is checked by ElectionContentPolicy (locked once voting opens).
 */
#[Layout('layouts.admin')]
class Show extends Component
{
    use WithFileUploads;

    public Election $election;

    public CandidateForm $candidate;

    public ?string $modal = null; // 'position' | 'candidate' | 'partylist'

    // Position form
    public ?int $positionId = null;

    public string $positionName = '';

    public int $maxSelections = 1;

    public bool $allowAbstain = true;

    // Partylist form
    public ?int $partylistId = null;

    public string $partylistName = '';

    public string $partylistColor = '#0055A5';

    public $partylistLogo = null;

    public function mount(Election $election): void
    {
        $this->authorize('view', $election);
    }

    public function closeModal(): void
    {
        $this->modal = null;
        $this->resetValidation();
    }

    // ---- Positions ------------------------------------------------------

    public function createPosition(): void
    {
        $this->authorize('create', [Position::class, $this->election]);
        $this->reset('positionId', 'positionName', 'maxSelections', 'allowAbstain');
        $this->modal = 'position';
    }

    public function editPosition(Position $position): void
    {
        $this->authorize('update', $position);
        $this->positionId = $position->id;
        $this->positionName = $position->name;
        $this->maxSelections = $position->max_selections;
        $this->allowAbstain = $position->allow_abstain;
        $this->modal = 'position';
    }

    public function savePosition(): void
    {
        $data = $this->validate([
            'positionName' => ['required', 'string', 'max:100'],
            'maxSelections' => ['required', 'integer', 'between:1,20'],
            'allowAbstain' => ['boolean'],
        ]);
        $attributes = ['name' => $data['positionName'], 'max_selections' => $data['maxSelections'], 'allow_abstain' => $data['allowAbstain']];

        if ($this->positionId) {
            $position = $this->election->positions()->findOrFail($this->positionId);
            $this->authorize('update', $position);
            $position->update($attributes);
        } else {
            $this->authorize('create', [Position::class, $this->election]);
            $position = $this->election->positions()->create($attributes + ['sort_order' => (int) $this->election->positions()->max('sort_order') + 1]);
        }

        AuditLog::record($this->positionId ? 'position.updated' : 'position.created', $position, ['name' => $position->name]);
        $this->closeModal();
        $this->dispatch('notify', message: 'Position saved.');
    }

    public function deletePosition(Position $position): void
    {
        $this->authorize('delete', $position);
        AuditLog::record('position.deleted', $this->election, ['name' => $position->name]);
        $position->delete();
        $this->dispatch('notify', message: 'Position deleted.');
    }

    /** @param  list<int|string>  $ids  position ids in their new order */
    public function reorderPositions(array $ids): void
    {
        $this->authorize('create', [Position::class, $this->election]);
        $this->applyOrder(Position::class, 'election_id', $this->election->id, $ids);
    }

    // ---- Candidates -----------------------------------------------------

    public function createCandidate(Position $position): void
    {
        $this->authorize('create', [Candidate::class, $this->election]);
        $this->candidate->reset();
        $this->candidate->position_id = $position->id;
        $this->modal = 'candidate';
    }

    public function editCandidate(Candidate $candidate): void
    {
        $this->authorize('update', $candidate);
        $this->candidate->setCandidate($candidate);
        $this->modal = 'candidate';
    }

    public function saveCandidate(): void
    {
        $existing = $this->candidate->candidate;
        $existing
            ? $this->authorize('update', $existing)
            : $this->authorize('create', [Candidate::class, $this->election]);

        $candidate = $this->candidate->save($this->election);

        AuditLog::record($existing ? 'candidate.updated' : 'candidate.created', $candidate, ['name' => $candidate->name]);
        $this->closeModal();
        $this->dispatch('notify', message: 'Candidate saved.');
    }

    public function deleteCandidate(Candidate $candidate): void
    {
        $this->authorize('delete', $candidate);
        AuditLog::record('candidate.deleted', $this->election, ['name' => $candidate->name]);
        if ($candidate->photo_path) {
            Storage::disk('public')->delete($candidate->photo_path);
        }
        $candidate->delete();
        $this->dispatch('notify', message: 'Candidate deleted.');
    }

    public function reorderCandidates(Position $position, array $ids): void
    {
        $this->authorize('update', $position);
        $this->applyOrder(Candidate::class, 'position_id', $position->id, $ids);
    }

    // ---- Partylists -----------------------------------------------------

    public function createPartylist(): void
    {
        $this->authorize('create', [Partylist::class, $this->election]);
        $this->reset('partylistId', 'partylistName', 'partylistColor', 'partylistLogo');
        $this->modal = 'partylist';
    }

    public function editPartylist(Partylist $partylist): void
    {
        $this->authorize('update', $partylist);
        $this->partylistId = $partylist->id;
        $this->partylistName = $partylist->name;
        $this->partylistColor = $partylist->color;
        $this->partylistLogo = null;
        $this->modal = 'partylist';
    }

    public function savePartylist(StoreUploadedImage $images): void
    {
        $data = $this->validate([
            'partylistName' => ['required', 'string', 'max:100'],
            'partylistColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'partylistLogo' => ['nullable', ...StoreUploadedImage::RULES],
        ]);

        $partylist = $this->partylistId ? $this->election->partylists()->findOrFail($this->partylistId) : null;
        $partylist
            ? $this->authorize('update', $partylist)
            : $this->authorize('create', [Partylist::class, $this->election]);

        $attributes = ['name' => $data['partylistName'], 'color' => $data['partylistColor']];
        if ($this->partylistLogo) {
            $attributes['logo_path'] = $images->handle($this->partylistLogo, 'partylists', 200, $partylist?->logo_path);
        }

        $partylist ? $partylist->update($attributes) : $partylist = $this->election->partylists()->create($attributes);

        AuditLog::record($this->partylistId ? 'partylist.updated' : 'partylist.created', $partylist, ['name' => $partylist->name]);
        $this->closeModal();
        $this->dispatch('notify', message: 'Partylist saved.');
    }

    public function deletePartylist(Partylist $partylist): void
    {
        $this->authorize('delete', $partylist);
        AuditLog::record('partylist.deleted', $this->election, ['name' => $partylist->name]);
        $partylist->delete(); // candidates keep running as independents (FK nullOnDelete)
        $this->dispatch('notify', message: 'Partylist deleted.');
    }

    /** The where() scope means ids from another election/position are silently ignored. */
    private function applyOrder(string $model, string $column, int $value, array $ids): void
    {
        foreach (array_values($ids) as $index => $id) {
            $model::where($column, $value)->whereKey((int) $id)->update(['sort_order' => $index]);
        }
    }

    public function render()
    {
        $this->election->refresh();

        return view('livewire.admin.elections.show', [
            'positions' => $this->election->positions()->with('candidates.partylist')->get(),
            'partylists' => $this->election->partylists()->withCount('candidates')->get(),
            'editable' => auth()->user()->can('create', [Position::class, $this->election]),
        ])->title($this->election->title);
    }
}
