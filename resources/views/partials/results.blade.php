{{-- Shared by the student results page and the admin live tally. Expects ElectionResults::for() data. --}}
<div class="grid gap-4 sm:grid-cols-3">
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Turnout</p>
        <p class="mt-1 text-3xl font-bold text-sti-blue">{{ $turnout }}%</p>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-200"><div class="h-full bg-sti-yellow" style="width: {{ $turnout }}%"></div></div>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Students voted</p>
        <p class="mt-1 text-3xl font-bold text-sti-navy">{{ number_format($voters) }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Registered voters</p>
        <p class="mt-1 text-3xl font-bold text-sti-navy">{{ number_format($eligible) }}</p>
    </div>
</div>

<div class="mt-6 grid gap-5 lg:grid-cols-2">
    @foreach ($positions as $result)
        <section class="card overflow-hidden" wire:key="result-{{ $result['position']->id }}">
            <header class="flex items-center justify-between bg-sti-navy px-4 py-3 text-white">
                <h2 class="font-bold">{{ $result['position']->name }}</h2>
                @if ($result['tie'])
                    <span class="badge bg-sti-yellow text-sti-navy">Tie</span>
                @endif
            </header>
            <ul class="space-y-4 p-4">
                @foreach ($result['rows'] as $row)
                    <li>
                        <div class="flex items-center gap-3">
                            <x-avatar :candidate="$row['candidate']" size="h-10 w-10" />
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-x-2 gap-y-0.5 font-semibold">
                                    {{ $row['candidate']->name }}
                                    @if ($row['winner'])
                                        <span class="badge bg-sti-yellow text-sti-navy">★ Winner</span>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-gray-500">{{ $row['candidate']->partylist?->name ?? 'Independent' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold tabular-nums">{{ number_format($row['votes']) }}</p>
                                <p class="text-xs tabular-nums text-gray-500">{{ $row['percent'] }}%</p>
                            </div>
                        </div>
                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-gray-100" role="img" aria-label="{{ $row['percent'] }} percent">
                            <div class="h-full rounded-full {{ $row['winner'] ? 'bg-sti-blue' : 'bg-gray-400' }} transition-all duration-500" style="width: {{ $row['percent'] }}%"></div>
                        </div>
                    </li>
                @endforeach
                @if ($result['position']->allow_abstain)
                    <li class="flex justify-between border-t border-gray-100 pt-3 text-sm text-gray-500">
                        <span>Abstained</span><span class="tabular-nums">{{ number_format($result['abstain']) }}</span>
                    </li>
                @endif
            </ul>
        </section>
    @endforeach
</div>
