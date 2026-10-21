<?php

namespace App\Livewire\Student;

use App\Enums\ElectionStatus;
use App\Models\Ballot;
use App\Models\Election;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.student')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public string $receiptCode = '';

    public ?array $receiptCheck = null;

    /** Confirms a ballot exists without revealing its choices. */
    public function verifyReceipt(): void
    {
        $this->validate(['receiptCode' => ['required', 'string', 'size:10']]);

        $key = 'receipt-check:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('receiptCode', 'Too many checks. Try again in a minute.');

            return;
        }
        RateLimiter::hit($key, 60);

        $ballot = Ballot::with('election:id,title')->where('receipt_code', Str::upper(trim($this->receiptCode)))->first();

        $this->receiptCheck = $ballot
            ? ['found' => true, 'election' => $ballot->election->title, 'at' => $ballot->submitted_at->format('M j, Y g:i A')]
            : ['found' => false];
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.student.dashboard', [
            'open' => Election::where('status', ElectionStatus::Open)->where('ends_at', '>', now())->orderBy('ends_at')->get(),
            'upcoming' => Election::where('status', ElectionStatus::Scheduled)->where('starts_at', '>', now())->orderBy('starts_at')->get(),
            'published' => Election::where('status', ElectionStatus::Published)->latest('results_published_at')->get(),
            'votedIds' => $user->electionVotes()->pluck('election_id')->all(),
        ]);
    }
}
