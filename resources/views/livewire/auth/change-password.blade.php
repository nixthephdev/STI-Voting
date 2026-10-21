<div>
    <h2 class="text-2xl font-bold text-sti-navy">Change password</h2>
    @if ($forced)
        <p class="mt-2 rounded-lg bg-sti-yellow/20 px-3 py-2 text-sm text-sti-navy">
            You are using a temporary password. Please set a new one before continuing.
        </p>
    @endif

    <form wire:submit="save" class="mt-6 space-y-5">
        <div>
            <label for="current_password" class="label">Current password</label>
            <input wire:model="current_password" id="current_password" type="password" autocomplete="current-password" required class="input py-3">
            @error('current_password') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">New password</label>
            <input wire:model="password" id="password" type="password" autocomplete="new-password" required class="input py-3">
            <p class="mt-1 text-xs text-gray-500">At least 8 characters with letters and numbers.</p>
            @error('password') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Confirm new password</label>
            <input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" required class="input py-3">
        </div>

        <button type="submit" class="btn-accent w-full py-3 text-base">Save new password</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" id="logout-form" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-xs font-semibold text-gray-500 hover:text-sti-blue">Log out</button>
    </form>
</div>
