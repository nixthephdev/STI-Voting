<?php

namespace App\Livewire\Admin;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Models\User;
use App\Services\ElectionResults;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Admin dashboard')]
class Dashboard extends Component
{
    #[Url]
    public ?int $electionId = null;

    public function mount(): void
    {
        $this->electionId ??= Election::where('status', ElectionStatus::Open)->orderBy('ends_at')->value('id')
            ?? Election::latest('starts_at')->value('id');
    }

    public function render(ElectionResults $results)
    {
        $election = $this->electionId ? Election::find($this->electionId) : null;
        $registered = User::students()->where('is_active', true)->count();
        $voted = $election ? $election->voters()->count() : 0;

        return view('livewire.admin.dashboard', [
            'elections' => Election::latest('starts_at')->get(['id', 'title', 'status']),
            'election' => $election,
            'registered' => $registered,
            'voted' => $voted,
            'turnout' => $registered ? round($voted / $registered * 100, 1) : 0,
            'byCourse' => $election ? $results->turnoutBy($election, ['course']) : collect(),
            'byYear' => $election ? $results->turnoutBy($election, ['year_level']) : collect(),
        ]);
    }
}
