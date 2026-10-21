<div class="space-y-8">
    <div>
        <p class="text-sm text-gray-500">Welcome,</p>
        <h1 class="text-2xl font-bold text-sti-navy">{{ auth()->user()->name }}</h1>
        <p class="text-sm text-gray-500">{{ auth()->user()->course }} · Year {{ auth()->user()->year_level }} · {{ auth()->user()->student_id }}</p>
    </div>

    <section>
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Open elections</h2>
        <div class="space-y-4">
            @forelse ($open as $election)
                @php($voted = in_array($election->id, $votedIds))
                <div class="card overflow-hidden" wire:key="open-{{ $election->id }}">
                    <div class="h-1.5 {{ $voted ? 'bg-green-500' : 'bg-sti-yellow' }}"></div>
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold text-sti-navy">{{ $election->title }}</h3>
                                @if ($election->description)
                                    <p class="mt-1 text-sm text-gray-600">{{ $election->description }}</p>
                                @endif
                            </div>
                            @if ($voted)
                                <span class="badge shrink-0 bg-green-100 text-green-800">✓ Voted</span>
                            @endif
                        </div>

                        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                @if ($election->starts_at->isFuture())
                                    <p class="text-xs text-gray-500">Opens {{ $election->starts_at->format('M j, g:i A') }}</p>
                                @else
                                    <p class="text-xs uppercase tracking-wide text-gray-500">Closes in</p>
                                    <p class="font-mono text-2xl font-bold text-sti-blue" x-data="countdown('{{ $election->ends_at->toIso8601String() }}')" x-text="label"></p>
                                    <p class="text-xs text-gray-500">{{ $election->ends_at->format('l, M j · g:i A') }}</p>
                                @endif
                            </div>

                            @if ($voted)
                                <p class="text-sm text-gray-600">Thank you for voting! Results will be posted after COMELEC publishes them.</p>
                            @elseif ($election->isVotingOpen())
                                <a href="{{ route('ballot', $election) }}" class="btn-accent w-full py-3 text-base sm:w-auto">Vote now &rarr;</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="card p-8 text-center text-sm text-gray-500">There are no open elections right now.</div>
            @endforelse
        </div>
    </section>

    @if ($upcoming->isNotEmpty())
        <section>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Upcoming</h2>
            <ul class="card divide-y divide-gray-100">
                @foreach ($upcoming as $election)
                    <li class="flex items-center justify-between gap-3 px-5 py-4">
                        <span class="font-medium">{{ $election->title }}</span>
                        <span class="text-right text-xs text-gray-500">Opens {{ $election->starts_at->format('M j, g:i A') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($published->isNotEmpty())
        <section>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Results</h2>
            <ul class="card divide-y divide-gray-100">
                @foreach ($published as $election)
                    <li>
                        <a href="{{ route('results', $election) }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-gray-50">
                            <span class="font-medium">{{ $election->title }}</span>
                            <span class="text-sm font-semibold text-sti-blue">View results &rarr;</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card p-5">
        <h2 class="font-semibold text-sti-navy">Verify your ballot receipt</h2>
        <p class="mt-1 text-sm text-gray-500">Enter the code you received after voting to confirm your ballot was counted.</p>
        <form wire:submit="verifyReceipt" class="mt-4 flex flex-col gap-2 sm:flex-row">
            <input wire:model="receiptCode" maxlength="10" placeholder="e.g. 7KQ2M9XPRA" class="input font-mono uppercase tracking-widest" aria-label="Receipt code" autocomplete="off">
            <button type="submit" class="btn-primary">Verify</button>
        </form>
        @error('receiptCode') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        @if ($receiptCheck)
            @if ($receiptCheck['found'])
                <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-800">✓ Ballot found and counted in <strong>{{ $receiptCheck['election'] }}</strong> ({{ $receiptCheck['at'] }}).</p>
            @else
                <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">No ballot matches that code. Check for typos.</p>
            @endif
        @endif
    </section>
</div>
