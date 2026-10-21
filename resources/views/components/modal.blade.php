{{-- Server-controlled modal: render inside @if($show...) and pass the Livewire close expression. --}}
@props(['title', 'close', 'maxWidth' => 'max-w-lg'])

<div class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-0 sm:items-center sm:p-4" x-data @keydown.escape.window="$wire.{{ $close }}">
    <div {{ $attributes->merge(['class' => "max-h-[95vh] w-full {$maxWidth} overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:rounded-xl"]) }} role="dialog" aria-modal="true">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <h3 class="text-lg font-bold text-sti-navy">{{ $title }}</h3>
            <button type="button" wire:click="{{ $close }}" class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Close">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div class="px-6 py-5">
            {{ $slot }}
        </div>
    </div>
</div>
