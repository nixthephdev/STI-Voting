<?php

namespace App\Livewire\Student;

use App\Actions\CastBallot;
use App\Models\Election;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ballot → Review → Done (receipt). Selections live in Alpine while choosing and are
 * re-validated on the server at review AND at submit.
 *
 * The receipt is returned in this response only. It is never stored in the session,
 * so nothing on the server links the student to their receipt code.
 */
#[Layout('layouts.student')]
class Ballot extends Component
{
    #[Locked]
    public Election $election;

    public string $step = 'ballot'; // ballot | review | done

    /** position_id => candidate ids ([] = abstain) */
    public array $selections = [];

    #[Locked]
    public ?string $receipt = null;

    public bool $alreadyVoted = false;

    public function mount(Election $election): void
    {
        if (auth()->user()->hasVotedIn($election)) {
            session()->flash('error', 'You have already voted in '.$election->title.'.');
            $this->redirectRoute('dashboard');

            return;
        }

        $this->authorize('vote', $election); // open, inside the time window, active student
    }

    public function review(array $selections, CastBallot $ballot): void
    {
        $this->resetErrorBag();
        $ballot->validatedVotes($this->election, $selections); // throws → errors shown on the ballot
        $this->selections = $selections;
        $this->step = 'review';
    }

    public function back(): void
    {
        $this->step = 'ballot';
    }

    public function submit(CastBallot $ballot): void
    {
        if ($this->step !== 'review') {
            return;
        }

        try {
            $cast = $ballot->handle(auth()->user(), $this->election, $this->selections, request()->ip(), request()->userAgent());
        } catch (ValidationException $e) {
            if (collect($e->errors())->flatten()->contains(CastBallot::ALREADY_VOTED)) {
                $this->alreadyVoted = true;
            }
            throw $e;
        }

        $this->receipt = $cast->receipt_code;
        $this->selections = [];
        $this->step = 'done';
    }

    public function render()
    {
        $positions = $this->election->positions()->with('candidates.partylist')->get();

        return view('livewire.student.ballot', [
            'positions' => $positions,
            'candidates' => $positions->flatMap->candidates->keyBy('id'),
        ])->title($this->election->title);
    }
}
