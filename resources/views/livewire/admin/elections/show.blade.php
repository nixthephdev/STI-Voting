<div>
    <a href="{{ route('admin.elections.index') }}" class="text-sm font-medium text-sti-blue hover:underline">&larr; All elections</a>

    <x-page-header :title="$election->title" :subtitle="$election->starts_at->format('M j, Y g:i A').' – '.$election->ends_at->format('M j, Y g:i A')">
        <x-status-badge :status="$election->status" class="self-center" />
    </x-page-header>

    @unless ($editable)
        <div class="mb-6 flex gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
            <p><strong>Ballot locked.</strong> This election is {{ $election->status->value }}, so positions, candidates and partylists can no longer be changed.</p>
        </div>
    @endunless

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Positions & candidates --}}
        <section class="xl:col-span-2">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-lg font-bold text-sti-navy">Positions &amp; candidates</h2>
                @if ($editable)
                    <button type="button" wire:click="createPosition" class="btn-primary">+ Position</button>
                @endif
            </div>
            @if ($editable && $positions->count() > 1)
                <p class="mb-3 text-xs text-gray-500">Drag positions or candidates to change the order on the ballot.</p>
            @endif

            <ul class="space-y-4" x-data="sortable(ids => $wire.reorderPositions(ids))">
                @forelse ($positions as $position)
                    <li class="card" wire:key="position-{{ $position->id }}" data-sort-id="{{ $position->id }}" @if ($editable) draggable="true" @endif>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3">
                            <div class="flex items-center gap-2">
                                @if ($editable)
                                    <span class="cursor-grab text-gray-400" title="Drag to reorder">⋮⋮</span>
                                @endif
                                <h3 class="font-semibold text-sti-navy">{{ $position->name }}</h3>
                                <span class="badge bg-gray-100 text-gray-600">Vote for {{ $position->max_selections }}</span>
                                @if ($position->allow_abstain)
                                    <span class="badge bg-gray-100 text-gray-600">Abstain allowed</span>
                                @endif
                            </div>
                            @if ($editable)
                                <div class="flex gap-1">
                                    <button type="button" wire:click="createCandidate({{ $position->id }})" class="btn-secondary px-3 py-1.5 text-xs">+ Candidate</button>
                                    <button type="button" wire:click="editPosition({{ $position->id }})" class="btn-secondary px-3 py-1.5 text-xs">Edit</button>
                                    <x-confirm action="deletePosition({{ $position->id }})" variant="danger" class="px-3 py-1.5 text-xs"
                                               title="Delete {{ $position->name }}?" message="Its candidates are deleted too." confirm="Delete">Delete</x-confirm>
                                </div>
                            @endif
                        </div>

                        <ul class="divide-y divide-gray-100" x-data="sortable(ids => $wire.reorderCandidates({{ $position->id }}, ids))">
                            @forelse ($position->candidates as $candidate)
                                <li class="flex items-center gap-3 px-4 py-3" wire:key="candidate-{{ $candidate->id }}" data-sort-id="{{ $candidate->id }}" @if ($editable) draggable="true" @endif>
                                    <x-avatar :candidate="$candidate" size="h-11 w-11" />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-medium">{{ $candidate->name }}</p>
                                        <p class="truncate text-xs text-gray-500">
                                            @if ($candidate->partylist)
                                                <span class="mr-1 inline-block h-2 w-2 rounded-full" style="background: {{ $candidate->partylist->color }}"></span>{{ $candidate->partylist->name }} ·
                                            @else
                                                Independent ·
                                            @endif
                                            {{ $candidate->courseYear() }}
                                        </p>
                                    </div>
                                    @if ($editable)
                                        <button type="button" wire:click="editCandidate({{ $candidate->id }})" class="text-xs font-semibold text-sti-blue hover:underline">Edit</button>
                                        <x-confirm action="deleteCandidate({{ $candidate->id }})" variant="danger" class="px-2 py-1 text-xs"
                                                   title="Remove {{ $candidate->name }}?" confirm="Remove">Remove</x-confirm>
                                    @endif
                                </li>
                            @empty
                                <li class="px-4 py-6 text-center text-sm text-gray-500">No candidates yet.</li>
                            @endforelse
                        </ul>
                    </li>
                @empty
                    <li class="card p-10 text-center text-sm text-gray-500">No positions yet. Add President, Vice President, and so on.</li>
                @endforelse
            </ul>
        </section>

        {{-- Partylists --}}
        <section>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-lg font-bold text-sti-navy">Partylists</h2>
                @if ($editable)
                    <button type="button" wire:click="createPartylist" class="btn-primary">+ Partylist</button>
                @endif
            </div>
            <ul class="card divide-y divide-gray-100">
                @forelse ($partylists as $partylist)
                    <li class="flex items-center gap-3 px-4 py-3" wire:key="partylist-{{ $partylist->id }}">
                        @if ($partylist->logo_path)
                            <img src="{{ Storage::disk('public')->url($partylist->logo_path) }}" alt="" class="h-9 w-9 rounded-full object-cover">
                        @else
                            <span class="h-9 w-9 shrink-0 rounded-full" style="background: {{ $partylist->color }}"></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $partylist->name }}</p>
                            <p class="text-xs text-gray-500">{{ $partylist->candidates_count }} candidates</p>
                        </div>
                        @if ($editable)
                            <button type="button" wire:click="editPartylist({{ $partylist->id }})" class="text-xs font-semibold text-sti-blue hover:underline">Edit</button>
                            <x-confirm action="deletePartylist({{ $partylist->id }})" variant="danger" class="px-2 py-1 text-xs"
                                       title="Delete {{ $partylist->name }}?" message="Its candidates will be listed as independents." confirm="Delete">Delete</x-confirm>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-gray-500">No partylists. Candidates run as independents.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Modals --}}
    @if ($modal === 'position')
        <x-modal :title="$positionId ? 'Edit position' : 'New position'" close="closeModal">
            <form wire:submit="savePosition" class="space-y-4">
                <div>
                    <label class="label" for="positionName">Position name</label>
                    <input wire:model="positionName" id="positionName" class="input" placeholder="President" list="position-names">
                    <datalist id="position-names">
                        @foreach (['President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'PRO', 'Representative'] as $name)
                            <option value="{{ $name }}">
                        @endforeach
                    </datalist>
                    @error('positionName') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="maxSelections">Students may choose up to</label>
                    <input wire:model="maxSelections" id="maxSelections" type="number" min="1" max="20" class="input w-32">
                    @error('maxSelections') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input wire:model="allowAbstain" type="checkbox" class="rounded border-gray-300 text-sti-blue focus:ring-sti-blue">
                    Allow students to abstain
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save</button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($modal === 'candidate')
        <x-modal :title="$candidate->candidate ? 'Edit candidate' : 'New candidate'" close="closeModal">
            <form wire:submit="saveCandidate" class="space-y-4">
                <div class="flex items-center gap-4">
                    @if ($candidate->photo && $candidate->photo->isPreviewable())
                        <img src="{{ $candidate->photo->temporaryUrl() }}" class="h-20 w-20 rounded-full object-cover" alt="Preview">
                    @elseif ($candidate->candidate)
                        <x-avatar :candidate="$candidate->candidate" size="h-20 w-20" />
                    @else
                        <span class="flex h-20 w-20 items-center justify-center rounded-full bg-gray-100 text-xs text-gray-400">No photo</span>
                    @endif
                    <div class="min-w-0">
                        <label class="label" for="photo">Photo</label>
                        <input wire:model="candidate.photo" id="photo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-sti-blue file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
                        <p class="mt-1 text-xs text-gray-500">JPG, PNG or WebP, max 2 MB. Cropped to 400×400.</p>
                        <div wire:loading wire:target="candidate.photo" class="text-xs text-sti-blue">Uploading…</div>
                        @error('candidate.photo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="label" for="cname">Full name</label>
                    <input wire:model="candidate.name" id="cname" class="input">
                    @error('candidate.name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="cposition">Position</label>
                        <select wire:model="candidate.position_id" id="cposition" class="input">
                            @foreach ($positions as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                        @error('candidate.position_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="cparty">Partylist</label>
                        <select wire:model="candidate.partylist_id" id="cparty" class="input">
                            <option value="">Independent</option>
                            @foreach ($partylists as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                        @error('candidate.partylist_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="ccourse">Course</label>
                        <select wire:model="candidate.course" id="ccourse" class="input">
                            <option value="">—</option>
                            @foreach (App\Models\User::COURSES as $c)
                                <option value="{{ $c }}">{{ $c }}</option>
                            @endforeach
                        </select>
                        @error('candidate.course') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="cyear">Year level</label>
                        <select wire:model="candidate.year_level" id="cyear" class="input">
                            <option value="">—</option>
                            @foreach ([1, 2, 3, 4] as $y)
                                <option value="{{ $y }}">Year {{ $y }}</option>
                            @endforeach
                        </select>
                        @error('candidate.year_level') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="label" for="cplatform">Platform</label>
                    <textarea wire:model="candidate.platform" id="cplatform" rows="4" class="input"></textarea>
                    @error('candidate.platform') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled">Save</button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($modal === 'partylist')
        <x-modal :title="$partylistId ? 'Edit partylist' : 'New partylist'" close="closeModal">
            <form wire:submit="savePartylist" class="space-y-4">
                <div>
                    <label class="label" for="pname">Name</label>
                    <input wire:model="partylistName" id="pname" class="input">
                    @error('partylistName') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="pcolor">Color</label>
                    <input wire:model="partylistColor" id="pcolor" type="color" class="h-10 w-20 cursor-pointer rounded border border-gray-300">
                    @error('partylistColor') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="plogo">Logo (optional)</label>
                    <input wire:model="partylistLogo" id="plogo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm">
                    @error('partylistLogo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
