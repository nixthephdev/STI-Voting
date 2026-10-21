<div>
    <x-page-header title="Audit log" subtitle="Every admin action, login and status change. Vote choices are never logged." />

    <div class="card mb-4 grid gap-3 p-4 sm:grid-cols-2">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search by user name or Student ID" class="input" aria-label="Search">
        <select wire:model.live="action" class="input" aria-label="Action">
            <option value="">All actions</option>
            @foreach ($actions as $a)
                <option value="{{ $a }}">{{ $a }}</option>
            @endforeach
        </select>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">When</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="hidden px-4 py-3 md:table-cell">Subject</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Details</th>
                        <th class="hidden px-4 py-3 sm:table-cell">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <tr wire:key="log-{{ $log->id }}">
                            <td class="whitespace-nowrap px-4 py-2.5 text-gray-500">{{ $log->created_at?->format('M j, g:i:s A') }}</td>
                            <td class="px-4 py-2.5">{{ $log->user?->name ?? 'System' }}<span class="block text-xs text-gray-400">{{ $log->user?->student_id }}</span></td>
                            <td class="px-4 py-2.5"><code class="rounded bg-gray-100 px-1.5 py-0.5 text-xs">{{ $log->action }}</code></td>
                            <td class="hidden px-4 py-2.5 text-xs text-gray-500 md:table-cell">{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td>
                            <td class="hidden max-w-xs truncate px-4 py-2.5 font-mono text-xs text-gray-500 lg:table-cell">{{ $log->meta ? json_encode($log->meta) : '' }}</td>
                            <td class="hidden px-4 py-2.5 text-xs text-gray-500 sm:table-cell">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $logs->links() }}</div>
    </div>
</div>
