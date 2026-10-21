<?php

namespace App\Livewire\Admin;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Services\ElectionResults;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Live vote counts, refreshed every 10 seconds. Admin only (ElectionPolicy::viewTally).
 */
#[Layout('layouts.admin')]
class Tally extends Component
{
    public ?Election $election = null;

    public function mount(?Election $election = null): void
    {
        $this->election = $election?->exists ? $election
            : (Election::where('status', ElectionStatus::Open)->orderBy('ends_at')->first()
                ?? Election::whereNot('status', ElectionStatus::Draft)->latest('starts_at')->first());

        if ($this->election) {
            $this->authorize('viewTally', $this->election);
        }
    }

    public function render(ElectionResults $results)
    {
        return view('livewire.admin.tally', $this->election ? $results->for($this->election) : [])
            ->with('elections', Election::whereNot('status', ElectionStatus::Draft)->latest('starts_at')->get(['id', 'title']))
            ->title('Live tally');
    }
}
