<div wire:poll.15s>
    <x-page-header title="Dashboard" :subtitle="\App\Support\Settings::get('campus').' · Commission on Elections'">
        @if ($elections->isNotEmpty())
            <select wire:model.live="electionId" class="input w-auto" aria-label="Election">
                @foreach ($elections as $e)
                    <option value="{{ $e->id }}">{{ $e->title }} ({{ $e->status->value }})</option>
                @endforeach
            </select>
        @endif
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Registered students</p>
            <p class="mt-2 text-3xl font-bold text-sti-navy">{{ number_format($registered) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Voted so far</p>
            <p class="mt-2 text-3xl font-bold text-sti-navy">{{ number_format($voted) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Live turnout</p>
            <p class="mt-2 text-3xl font-bold text-sti-blue">{{ $turnout }}%</p>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-200"><div class="h-full bg-sti-yellow transition-all" style="width: {{ $turnout }}%"></div></div>
        </div>
        <div class="card bg-sti-navy p-5 text-white">
            @if ($election)
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-200">{{ $election->status === App\Enums\ElectionStatus::Open ? 'Closes in' : 'Status' }}</p>
                    <x-status-badge :status="$election->status" />
                </div>
                @if ($election->status === App\Enums\ElectionStatus::Open)
                    <p class="mt-2 font-mono text-3xl font-bold text-sti-yellow" wire:ignore wire:key="countdown-{{ $election->id }}" x-data="countdown('{{ $election->ends_at->toIso8601String() }}')" x-text="label"></p>
                @else
                    <p class="mt-2 text-lg font-semibold">{{ $election->status->label() }}</p>
                @endif
                <p class="mt-1 text-xs text-blue-200">{{ $election->ends_at->format('M j, Y g:i A') }}</p>
            @else
                <p class="text-sm text-blue-200">No elections yet.</p>
            @endif
        </div>
    </div>

    @if ($election)
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            @foreach (['Turnout by course' => [$byCourse, 'course'], 'Turnout by year level' => [$byYear, 'year_level']] as $heading => [$rows, $key])
                <section class="card p-5">
                    <h2 class="font-semibold text-sti-navy">{{ $heading }}</h2>
                    <div class="mt-4 h-64" wire:key="chart-{{ $key }}-{{ md5($rows->toJson()) }}"
                         x-data="chart('bar', @js($rows->map(fn ($r) => $key === 'year_level' ? 'Year '.$r->$key : $r->$key)), @js($rows->pluck('turnout')), 'Turnout %')">
                        <canvas x-ref="canvas" role="img" aria-label="{{ $heading }}"></canvas>
                    </div>
                    <table class="mt-4 w-full text-sm">
                        <thead class="text-left text-xs uppercase text-gray-500">
                            <tr><th class="py-1">{{ $key === 'year_level' ? 'Year' : 'Course' }}</th><th class="py-1 text-right">Voted</th><th class="py-1 text-right">Registered</th><th class="py-1 text-right">Turnout</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 tabular-nums">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="py-1.5">{{ $key === 'year_level' ? 'Year '.$row->$key : $row->$key }}</td>
                                    <td class="py-1.5 text-right">{{ $row->voted }}</td>
                                    <td class="py-1.5 text-right">{{ $row->registered }}</td>
                                    <td class="py-1.5 text-right font-semibold">{{ $row->turnout }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endforeach
        </div>
    @endif
</div>
