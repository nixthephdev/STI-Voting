<div @if ($election?->status === App\Enums\ElectionStatus::Open) wire:poll.10s @endif>
    <x-page-header title="Live tally" :subtitle="$election ? $election->title : 'No election has started yet.'">
        @if ($elections->count() > 1)
            <select class="input w-auto" aria-label="Election" onchange="window.location = this.value">
                @foreach ($elections as $e)
                    <option value="{{ route('admin.tally', $e) }}" @selected($e->id === $election?->id)>{{ $e->title }}</option>
                @endforeach
            </select>
        @endif
    </x-page-header>

    @if ($election)
        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-gray-500">
            <x-status-badge :status="$election->status" />
            @if ($election->status === App\Enums\ElectionStatus::Open)
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 animate-pulse rounded-full bg-green-500"></span>Updating every 10 seconds</span>
            @endif
            <span>· Last updated {{ now()->format('g:i:s A') }}</span>
            <span class="rounded bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">Admin only. Do not project before results are published.</span>
        </div>

        @include('partials.results')
    @endif
</div>
