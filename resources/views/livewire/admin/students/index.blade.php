<div>
    <x-page-header title="Students" subtitle="Registered voters. Import a CSV to add students in bulk.">
        <a href="{{ route('admin.students.template') }}" class="btn-secondary">CSV template</a>
        <button type="button" wire:click="$set('showImport', true)" class="btn-accent">Import CSV</button>
    </x-page-header>

    <div class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search name, Student ID, email" class="input lg:col-span-2" aria-label="Search">
        <select wire:model.live="course" class="input" aria-label="Course">
            <option value="">All courses</option>
            @foreach (App\Models\User::COURSES as $c)
                <option value="{{ $c }}">{{ $c }}</option>
            @endforeach
        </select>
        <select wire:model.live="year" class="input" aria-label="Year level">
            <option value="">All years</option>
            @foreach ([1, 2, 3, 4] as $y)
                <option value="{{ $y }}">Year {{ $y }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <select wire:model.live="voted" class="input" aria-label="Voted status">
                <option value="">Voted & not voted</option>
                <option value="yes">Voted</option>
                <option value="no">Not voted</option>
            </select>
        </div>
        @if ($elections->isNotEmpty())
            <label class="flex items-center gap-2 text-xs text-gray-500 sm:col-span-2 lg:col-span-5">
                Voting status for
                <select wire:model.live="electionId" class="input w-auto py-1.5 text-xs">
                    @foreach ($elections as $e)
                        <option value="{{ $e->id }}">{{ $e->title }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Student</th>
                        <th class="hidden px-4 py-3 md:table-cell">Course / Year / Section</th>
                        <th class="px-4 py-3">Voted</th>
                        <th class="hidden px-4 py-3 sm:table-cell">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($students as $student)
                        <tr wire:key="student-{{ $student->id }}" @class(['bg-gray-50 text-gray-400' => ! $student->is_active])>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900">{{ $student->name }}</p>
                                <p class="font-mono text-xs text-gray-500">{{ $student->student_id }}</p>
                            </td>
                            <td class="hidden px-4 py-3 md:table-cell">{{ $student->course }} · {{ $student->year_level }} · {{ $student->section }}</td>
                            <td class="px-4 py-3">
                                @if ($student->has_voted)
                                    <span class="badge bg-green-100 text-green-800">Voted</span>
                                @else
                                    <span class="badge whitespace-nowrap bg-gray-100 text-gray-600">Not yet</span>
                                @endif
                            </td>
                            <td class="hidden px-4 py-3 sm:table-cell">
                                @if ($student->is_active)
                                    <span class="badge bg-blue-50 text-sti-blue">Active</span>
                                @else
                                    <span class="badge bg-red-100 text-red-700">Inactive</span>
                                @endif
                                @if ($student->must_change_password)
                                    <span class="badge bg-sti-yellow/30 text-sti-navy">Temp password</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right"><div class="flex flex-col items-end gap-1.5 sm:flex-row sm:justify-end">
                                <x-confirm action="toggleActive({{ $student->id }})" :variant="$student->is_active ? 'danger' : 'primary'" class="px-2.5 py-1 text-xs"
                                           :title="($student->is_active ? 'Deactivate ' : 'Activate ').$student->name.'?'"
                                           :message="$student->is_active ? 'They will be logged out and cannot vote.' : 'They will be able to log in and vote again.'"
                                           :confirm="$student->is_active ? 'Deactivate' : 'Activate'">{{ $student->is_active ? 'Deactivate' : 'Activate' }}</x-confirm>
                                <x-confirm action="resetPassword({{ $student->id }})" variant="secondary" class="px-2.5 py-1 text-xs"
                                           title="Reset password for {{ $student->name }}?" message="A new temporary password will be shown once. They must change it at next login."
                                           confirm="Reset password">Reset password</x-confirm>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">No students match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $students->links() }}</div>
    </div>

    @if ($resetResult)
        <x-modal title="Temporary password" close="$set('resetResult', null)">
            <p class="text-sm text-gray-600">Give this to <strong>{{ $resetResult['name'] }}</strong> ({{ $resetResult['student_id'] }}). It is shown only once.</p>
            <p class="mt-4 select-all rounded-lg bg-gray-100 px-4 py-3 text-center font-mono text-2xl font-bold tracking-wider text-sti-navy">{{ $resetResult['password'] }}</p>
            <div class="mt-6 flex justify-end">
                <button type="button" wire:click="$set('resetResult', null)" class="btn-primary">Done</button>
            </div>
        </x-modal>
    @endif

    @if ($showImport)
        <x-modal title="Import students from CSV" close="closeImport">
            @if ($importResult)
                <div class="space-y-4">
                    <p class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800"><strong>{{ $importResult['created'] }}</strong> students created.</p>
                    @if ($importResult['token'])
                        <a href="{{ route('admin.students.credentials', $importResult['token']) }}" class="btn-accent w-full">Download credentials sheet</a>
                        <p class="text-xs text-gray-500">Contains the temporary passwords. The link expires in 30 minutes. Students must change their password at first login.</p>
                    @endif
                    @if ($importResult['errors'])
                        <div>
                            <p class="text-sm font-semibold text-red-700">{{ count($importResult['errors']) }} rows skipped</p>
                            <ul class="mt-2 max-h-48 space-y-1 overflow-y-auto rounded-lg bg-red-50 p-3 text-xs text-red-800">
                                @foreach ($importResult['errors'] as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="flex justify-end"><button type="button" wire:click="closeImport" class="btn-primary">Done</button></div>
                </div>
            @else
                <form wire:submit="import" class="space-y-4">
                    <p class="text-sm text-gray-600">Columns: <code class="rounded bg-gray-100 px-1 text-xs">{{ implode(', ', App\Actions\ImportStudents::COLUMNS) }}</code>. Existing Student IDs are skipped.</p>
                    <input wire:model="csv" type="file" accept=".csv,text/csv" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-sti-blue file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
                    @error('csv') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeImport" class="btn-secondary">Cancel</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="csv,import">
                            <span wire:loading.remove wire:target="import">Import</span>
                            <span wire:loading wire:target="import">Importing…</span>
                        </button>
                    </div>
                </form>
            @endif
        </x-modal>
    @endif
</div>
