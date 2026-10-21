<div>
    <x-page-header title="Elections" subtitle="Create elections and control when voting opens and closes.">
        @can('create', App\Models\Election::class)
            <button type="button" wire:click="create" class="btn-accent">+ New election</button>
        @endcan
    </x-page-header>

    @error('status')
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="space-y-4">
        @forelse ($elections as $election)
            <div class="card p-5" wire:key="election-{{ $election->id }}">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.elections.show', $election) }}" class="text-lg font-bold text-sti-navy hover:text-sti-blue">{{ $election->title }}</a>
                            <x-status-badge :status="$election->status" />
                        </div>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $election->starts_at->format('M j, Y g:i A') }} – {{ $election->ends_at->format('M j, Y g:i A') }}
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ $election->positions_count }} positions · {{ $election->candidates_count }} candidates · {{ $election->voters_count }} voted
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.elections.show', $election) }}" class="btn-secondary">Manage ballot</a>

                        @if (in_array($election->status->value, ['open', 'closed', 'published']))
                            <a href="{{ route('admin.tally', $election) }}" class="btn-secondary">Live tally</a>
                        @endif

                        @can('update', $election)
                            <button type="button" wire:click="edit({{ $election->id }})" class="btn-secondary">Edit</button>
                        @endcan

                        @switch($election->status->value)
                            @case('draft')
                                <x-confirm action="changeStatus({{ $election->id }}, 'schedule')" title="Schedule this election?"
                                           message="Voting opens automatically at {{ $election->starts_at->format('M j, g:i A') }}." confirm="Schedule">Schedule</x-confirm>
                                <x-confirm action="changeStatus({{ $election->id }}, 'open')" title="Open voting now?"
                                           message="Students can vote immediately. Positions and candidates will be locked." confirm="Open now" variant="accent">Open now</x-confirm>
                                @break
                            @case('scheduled')
                                <x-confirm action="changeStatus({{ $election->id }}, 'open')" title="Open voting now?"
                                           message="Students can vote immediately. Positions and candidates will be locked." confirm="Open now" variant="accent">Open now</x-confirm>
                                @break
                            @case('open')
                                <x-confirm action="changeStatus({{ $election->id }}, 'close')" title="Close voting now?"
                                           message="No more ballots will be accepted. This cannot be undone." confirm="Close now" variant="danger">Close now</x-confirm>
                                @break
                            @case('closed')
                                <x-confirm action="changeStatus({{ $election->id }}, 'publish')" title="Publish the results?"
                                           message="All students will be able to see vote counts and winners." confirm="Publish results" variant="accent">Publish results</x-confirm>
                                @break
                        @endswitch

                        @can('delete', $election)
                            <x-confirm action="delete({{ $election->id }})" title="Delete this election?"
                                       message="Its positions, candidates and partylists are deleted too." confirm="Delete" variant="danger">Delete</x-confirm>
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-sm text-gray-500">No elections yet. Create one to get started.</div>
        @endforelse
    </div>

    @if ($showForm)
        <x-modal :title="$form->election ? 'Edit election' : 'New election'" close="$set('showForm', false)">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="label" for="title">Title</label>
                    <input wire:model="form.title" id="title" class="input" placeholder="SSG Election 2026">
                    @error('form.title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="description">Description</label>
                    <textarea wire:model="form.description" id="description" rows="3" class="input"></textarea>
                    @error('form.description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="starts_at">Voting opens</label>
                        <input wire:model="form.starts_at" id="starts_at" type="datetime-local" class="input">
                        @error('form.starts_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="ends_at">Voting closes</label>
                        <input wire:model="form.ends_at" id="ends_at" type="datetime-local" class="input">
                        @error('form.ends_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
