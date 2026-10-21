<div x-data="{ show: false, message: '', timer: null }"
     x-on:notify.window="message = $event.detail.message; show = true; clearTimeout(timer); timer = setTimeout(() => show = false, 4000)"
     x-show="show" x-cloak x-transition
     class="no-print fixed inset-x-4 bottom-4 z-[60] mx-auto max-w-sm rounded-lg bg-sti-navy px-4 py-3 text-sm font-medium text-white shadow-lg sm:inset-x-auto sm:right-4"
     role="status" aria-live="polite">
    <span x-text="message"></span>
</div>
