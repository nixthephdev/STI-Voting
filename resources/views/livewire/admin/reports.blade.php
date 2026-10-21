<div>
    <x-page-header title="Reports" subtitle="Official results (PDF) and turnout (CSV) per election.">
        <a href="{{ route('admin.audit') }}" class="btn-secondary">View audit log</a>
    </x-page-header>

    <div class="card divide-y divide-gray-100">
        @forelse ($elections as $election)
            <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between" wire:key="report-{{ $election->id }}">
                <div>
                    <div class="flex items-center gap-2">
                        <p class="font-semibold text-sti-navy">{{ $election->title }}</p>
                        <x-status-badge :status="$election->status" />
                    </div>
                    <p class="text-xs text-gray-500">{{ $election->starts_at->format('M j, Y') }} – {{ $election->ends_at->format('M j, Y') }} · {{ $election->voters_count }} voted</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if (in_array($election->status->value, ['closed', 'published']))
                        <a href="{{ route('admin.reports.results-pdf', $election) }}" class="btn-primary">Results PDF</a>
                    @else
                        <span class="btn-secondary cursor-not-allowed opacity-60" title="Available after voting closes">Results PDF</span>
                    @endif
                    <a href="{{ route('admin.reports.turnout-csv', $election) }}" class="btn-secondary">Turnout CSV</a>
                </div>
            </div>
        @empty
            <p class="p-10 text-center text-sm text-gray-500">No elections have started yet.</p>
        @endforelse
    </div>
</div>
