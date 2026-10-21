<?php

namespace App\Livewire\Admin\Elections;

use App\Actions\ChangeElectionStatus;
use App\Livewire\Forms\ElectionForm;
use App\Models\AuditLog;
use App\Models\Election;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Elections')]
class Index extends Component
{
    public ElectionForm $form;

    public bool $showForm = false;

    public function create(): void
    {
        $this->authorize('create', Election::class);
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->starts_at = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');
        $this->form->ends_at = now()->addDays(3)->setTime(17, 0)->format('Y-m-d\TH:i');
        $this->showForm = true;
    }

    public function edit(Election $election): void
    {
        $this->authorize('update', $election);
        $this->form->resetValidation();
        $this->form->setElection($election);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->form->election
            ? $this->authorize('update', $this->form->election)
            : $this->authorize('create', Election::class);

        $isNew = ! $this->form->election;
        $election = $this->form->save();
        AuditLog::record($isNew ? 'election.created' : 'election.updated', $election, ['title' => $election->title]);

        $this->showForm = false;
        $this->dispatch('notify', message: 'Election saved.');
    }

    public function delete(Election $election): void
    {
        $this->authorize('delete', $election);
        AuditLog::record('election.deleted', null, ['id' => $election->id, 'title' => $election->title]);
        $election->delete();
        $this->dispatch('notify', message: 'Election deleted.');
    }

    public function changeStatus(Election $election, string $to, ChangeElectionStatus $status): void
    {
        $this->authorize('changeStatus', $election);

        match ($to) {
            'schedule' => $status->schedule($election),
            'open' => $status->open($election),
            'close' => $status->close($election),
            'publish' => $status->publish($election),
        };

        $this->dispatch('notify', message: "\"{$election->title}\" is now {$election->status->value}.");
    }

    public function render()
    {
        return view('livewire.admin.elections.index', [
            'elections' => Election::withCount(['positions', 'candidates', 'voters'])->latest('starts_at')->get(),
        ]);
    }
}
