<?php

namespace App\Livewire\Admin;

use App\Enums\ElectionStatus;
use App\Models\Election;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Reports')]
class Reports extends Component
{
    public function render()
    {
        return view('livewire.admin.reports', [
            'elections' => Election::whereNot('status', ElectionStatus::Draft)->withCount('voters')->latest('starts_at')->get(),
        ]);
    }
}
