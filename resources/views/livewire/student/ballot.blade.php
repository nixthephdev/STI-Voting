<div>
    @if ($step === 'ballot')
        <div wire:key="step-ballot"
             x-data="ballot(@js($positions->map(fn ($p) => ['id' => $p->id, 'max' => $p->max_selections, 'abstain' => $p->allow_abstain])), @js((object) $selections))">

            {{-- Sticky progress --}}
            <div class="sticky top-0 z-20 -mx-4 mb-4 border-b border-gray-200 bg-white/95 px-4 py-3 backdrop-blur">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-semibold text-sti-navy">{{ $election->title }}</span>
                    <span class="font-medium text-gray-600"><span x-text="doneCount"></span> of <span x-text="total"></span> positions done</span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-200">
                    <div class="h-full rounded-full bg-sti-yellow transition-all duration-300" :style="`width: ${total ? doneCount / total * 100 : 0}%`"></div>
                </div>
            </div>

            @error('ballot')
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            <div class="space-y-5">
                @foreach ($positions as $position)
                    <section class="card overflow-hidden" wire:key="pos-{{ $position->id }}" :class="done({{ $position->id }}) && 'ring-2 ring-green-500/40'">
                        <header class="flex items-center justify-between gap-2 bg-sti-navy px-4 py-3 text-white">
                            <div>
                                <h2 class="font-bold">{{ $position->name }}</h2>
                                <p class="text-xs text-blue-200">
                                    {{ $position->max_selections > 1 ? "Vote for up to {$position->max_selections}" : 'Vote for 1' }}
                                </p>
                            </div>
                            <span x-show="done({{ $position->id }})" x-cloak class="badge bg-green-500 text-white">✓ Done</span>
                        </header>

                        @error("selections.{$position->id}")
                            <p class="bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</p>
                        @enderror

                        <div class="divide-y divide-gray-100">
                            @foreach ($position->candidates as $candidate)
                                <div x-data="{ more: false }" wire:key="cand-{{ $candidate->id }}"
                                     :class="has({{ $position->id }}, {{ $candidate->id }}) ? 'bg-sti-blue/5' : ''">
                                    <label class="flex cursor-pointer items-center gap-3 px-4 py-3"
                                           :class="!has({{ $position->id }}, {{ $candidate->id }}) && full({{ $position->id }}, {{ $position->max_selections }}) && {{ $position->max_selections }} > 1 ? 'opacity-50' : ''">
                                        <input type="{{ $position->max_selections > 1 ? 'checkbox' : 'radio' }}"
                                               name="position-{{ $position->id }}"
                                               class="{{ $position->max_selections > 1 ? 'rounded' : '' }} h-5 w-5 shrink-0 border-gray-300 text-sti-blue focus:ring-sti-blue"
                                               :checked="has({{ $position->id }}, {{ $candidate->id }})"
                                               :disabled="{{ $position->max_selections }} > 1 && !has({{ $position->id }}, {{ $candidate->id }}) && full({{ $position->id }}, {{ $position->max_selections }})"
                                               @change="pick({{ $position->id }}, {{ $candidate->id }}, {{ $position->max_selections }})">
                                        <x-avatar :candidate="$candidate" size="h-16 w-16" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-semibold text-gray-900">{{ $candidate->name }}</span>
                                            @if ($candidate->partylist)
                                                <span class="mt-0.5 inline-flex items-center gap-1 text-xs font-medium" style="color: {{ $candidate->partylist->color }}">
                                                    <span class="h-2 w-2 rounded-full" style="background: {{ $candidate->partylist->color }}"></span>{{ $candidate->partylist->name }}
                                                </span>
                                            @else
                                                <span class="mt-0.5 block text-xs text-gray-500">Independent</span>
                                            @endif
                                            <span class="block text-xs text-gray-500">{{ $candidate->courseYear() }}</span>
                                        </span>
                                    </label>
                                    @if ($candidate->platform)
                                        <div class="px-4 pb-3 pl-12">
                                            <button type="button" @click="more = !more" class="text-xs font-semibold text-sti-blue" :aria-expanded="more">
                                                <span x-text="more ? 'Hide platform' : 'Read platform'"></span>
                                            </button>
                                            <p x-show="more" x-collapse x-cloak class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $candidate->platform }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endforeach

                            @if ($position->allow_abstain)
                                <label class="flex cursor-pointer items-center gap-3 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                    <input type="radio" name="abstain-{{ $position->id }}" class="h-5 w-5 border-gray-300 text-gray-500 focus:ring-gray-400"
                                           :checked="abstained[{{ $position->id }}]" @change="abstain({{ $position->id }})">
                                    Abstain (no vote for {{ $position->name }})
                                </label>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="sticky bottom-0 -mx-4 mt-6 border-t border-gray-200 bg-white/95 px-4 py-3 backdrop-blur">
                <button type="button" class="btn-accent w-full py-3 text-base"
                        :disabled="doneCount < total"
                        @click="$wire.review(payload())">
                    <span x-show="doneCount < total">Complete all positions to continue</span>
                    <span x-show="doneCount === total" x-cloak>Review my ballot &rarr;</span>
                </button>
            </div>
        </div>
    @endif

    @if ($step === 'review')
        <div wire:key="step-review" class="space-y-4">
            <div>
                <h1 class="text-2xl font-bold text-sti-navy">Review your ballot</h1>
                <p class="text-sm text-gray-500">Check your choices carefully. You cannot change your vote after submitting.</p>
            </div>

            @if ($alreadyVoted)
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    You have already voted. <a href="{{ route('dashboard') }}" class="font-semibold underline">Back to dashboard</a>
                </div>
            @else
                @error('ballot')
                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
                @enderror
            @endif

            <ul class="card divide-y divide-gray-100">
                @foreach ($positions as $position)
                    <li class="px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $position->name }}</p>
                        @forelse ($selections[$position->id] ?? [] as $candidateId)
                            @php($c = $candidates[$candidateId] ?? null)
                            @if ($c)
                                <div class="mt-2 flex items-center gap-3">
                                    <x-avatar :candidate="$c" size="h-10 w-10" />
                                    <div>
                                        <p class="font-semibold">{{ $c->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $c->partylist?->name ?? 'Independent' }}</p>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <p class="mt-1 text-sm italic text-gray-500">Abstained</p>
                        @endforelse
                    </li>
                @endforeach
            </ul>

            @unless ($alreadyVoted)
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                    <button type="button" wire:click="back" class="btn-secondary py-3">&larr; Go back and change</button>
                    <x-confirm action="submit" variant="accent" class="w-full py-3 text-base sm:w-auto"
                               title="Submit your ballot?" message="You cannot change your vote after submitting." confirm="Yes, submit my ballot">
                        Submit ballot
                    </x-confirm>
                </div>
            @endunless
        </div>
    @endif

    @if ($step === 'done')
        <div wire:key="step-done" class="mx-auto max-w-md text-center">
            <div class="card p-8">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-3xl text-green-600">✓</div>
                <h1 class="mt-4 text-2xl font-bold text-sti-navy">Your vote has been cast!</h1>
                <p class="mt-1 text-sm text-gray-500">{{ $election->title }}</p>

                <div class="mt-6 rounded-xl border-2 border-dashed border-sti-blue/40 bg-sti-blue/5 p-4">
                    <p class="text-xs font-semibold uppercase tracking-widest text-gray-500">Ballot receipt code</p>
                    <p class="mt-1 select-all font-mono text-3xl font-bold tracking-[0.2em] text-sti-navy">{{ $receipt }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ now()->format('M j, Y g:i A') }}</p>
                </div>

                <p class="mt-4 text-sm text-gray-600">
                    Save this code. You can use it on your dashboard to confirm your ballot was counted.
                    It does not reveal who you voted for, and it is not shown again.
                </p>

                <div class="no-print mt-6 flex flex-col gap-2">
                    <button type="button" onclick="window.print()" class="btn-primary py-3">Print / save receipt</button>
                    <a href="{{ route('dashboard') }}" class="btn-secondary py-3">Back to dashboard</a>
                </div>
            </div>
        </div>
    @endif
</div>
