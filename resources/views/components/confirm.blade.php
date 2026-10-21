{{-- Button + confirmation modal. The confirm button runs `action` on the Livewire component. --}}
@props([
    'action',
    'title' => 'Are you sure?',
    'message' => '',
    'confirm' => 'Confirm',
    'variant' => 'primary',
])

<div x-data="{ open: false }" class="inline-block">
    <button type="button" @click="open = true" {{ $attributes->merge(['class' => 'btn-'.$variant]) }}>{{ $slot }}</button>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-4 sm:items-center" @keydown.escape.window="open = false">
            <div @click.outside="open = false" class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl" role="dialog" aria-modal="true">
                <h3 class="text-lg font-bold text-sti-navy">{{ $title }}</h3>
                @if ($message)
                    <p class="mt-2 text-sm text-gray-600">{{ $message }}</p>
                @endif
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="btn-secondary" @click="open = false">Cancel</button>
                    <button type="button" class="btn-{{ $variant }}" wire:click="{{ $action }}" @click="open = false" wire:loading.attr="disabled">{{ $confirm }}</button>
                </div>
            </div>
        </div>
    </template>
</div>
