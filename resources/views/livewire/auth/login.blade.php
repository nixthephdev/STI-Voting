<div>
    <h2 class="text-2xl font-bold text-sti-navy">Sign in</h2>
    <p class="mt-1 text-sm text-gray-500">Use your Student ID and password.</p>

    <form wire:submit="login" class="mt-6 space-y-5">
        <div>
            <label for="login" class="label">Student ID</label>
            <input wire:model="form.login" id="login" type="text" inputmode="text" autocomplete="username" required autofocus
                   placeholder="e.g. 02000123456" class="input py-3">
            @error('form.login') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div x-data="{ show: false }">
            <label for="password" class="label">Password</label>
            <div class="relative">
                <input wire:model="form.password" id="password" :type="show ? 'text' : 'password'" autocomplete="current-password" required class="input py-3 pr-16">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-sti-blue" x-text="show ? 'Hide' : 'Show'"></button>
            </div>
            @error('form.password') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn-accent w-full py-3 text-base" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="login">Sign in</span>
            <span wire:loading wire:target="login">Signing in…</span>
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-gray-500">Forgot your password? Ask the election administrator to reset it.</p>
</div>
