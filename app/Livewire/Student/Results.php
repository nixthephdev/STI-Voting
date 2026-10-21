<?php

namespace App\Livewire\Student;

use App\Models\Election;
use App\Services\ElectionResults;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.student')]
class Results extends Component
{
    public Election $election;

    public function mount(Election $election): void
    {
        $this->authorize('viewResults', $election); // published only (admins always)
    }

    public function render(ElectionResults $results)
    {
        return view('livewire.student.results', $results->for($this->election))
            ->title('Results · '.$this->election->title);
    }
}
