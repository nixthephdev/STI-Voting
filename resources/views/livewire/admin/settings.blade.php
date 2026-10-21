<div class="max-w-2xl">
    <x-page-header title="Settings" subtitle="Branding shown on the login page, headers and PDF reports." />

    <form wire:submit="save" class="card space-y-5 p-6">
        <div>
            <label class="label" for="school_name">School name</label>
            <input wire:model="school_name" id="school_name" class="input">
            @error('school_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="campus">Campus</label>
            <input wire:model="campus" id="campus" class="input" placeholder="STI College Legazpi">
            @error('campus') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="label">Logo</span>
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex h-20 w-40 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 p-2">
                    @if ($logo && $logo->isPreviewable())
                        <img src="{{ $logo->temporaryUrl() }}" alt="Preview" class="max-h-full">
                    @else
                        <x-logo class="max-h-16 w-auto" />
                    @endif
                </div>
                <div class="text-sm">
                    <input wire:model="logo" type="file" accept="image/jpeg,image/png,image/webp" class="block text-sm" aria-label="Upload logo">
                    <p class="mt-1 text-xs text-gray-500">
                        Overrides <code>public/images/sti-logo.png</code>. JPG, PNG or WebP, max 2 MB.
                        @unless ($logoUrl) No logo found, so the "STI College" text is shown. @endunless
                    </p>
                    @if ($hasOverride)
                        <button type="button" wire:click="removeLogo" class="mt-2 text-xs font-semibold text-red-600 hover:underline">Remove uploaded logo</button>
                    @endif
                </div>
            </div>
            @error('logo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled">Save settings</button>
        </div>
    </form>
</div>
