<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-gray-100 font-sans text-gray-900 antialiased" x-data="{ nav: false }">
    @php
        $links = [
            ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['admin.elections.index', 'admin.elections.*', 'Elections', 'M9 12l2 2 4-4M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z'],
            ['admin.students.index', 'admin.students.*', 'Students', 'M17 20h5v-2a4 4 0 00-5-3.9M9 20H2v-2a4 4 0 015-3.9m5-2.1a4 4 0 100-8 4 4 0 000 8z'],
            ['admin.tally', 'admin.tally', 'Live tally', 'M4 19V9m6 10V5m6 14v-7m4 7H2'],
            ['admin.reports', 'admin.reports*', 'Reports', 'M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z'],
            ['admin.audit', 'admin.audit', 'Audit log', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['admin.settings', 'admin.settings', 'Settings', 'M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.6 1.1 1.7 1.7 0 012.4 2.4 1.7 1.7 0 001 2.6 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1 2.6 1.7 1.7 0 01-2.4 2.4 1.7 1.7 0 00-2.6 1 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.6-1 1.7 1.7 0 01-2.4-2.4 1.7 1.7 0 00-1-2.6 1.7 1.7 0 010-3.4 1.7 1.7 0 001-2.6 1.7 1.7 0 012.4-2.4 1.7 1.7 0 002.6-1.1zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
        ];
    @endphp

    {{-- Mobile top bar --}}
    <header class="no-print flex items-center justify-between bg-sti-navy px-4 py-3 text-white lg:hidden">
        <button type="button" @click="nav = true" class="rounded p-1 hover:bg-white/10" aria-label="Open menu">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="text-sm font-semibold">Admin Panel</span>
        <span class="w-8"></span>
    </header>

    <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'"
           class="no-print fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sti-navy text-blue-100 transition-transform lg:translate-x-0">
        <div class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
            <span class="rounded-lg bg-white p-1.5"><x-logo class="h-8 w-auto text-base" /></span>
            <div class="leading-tight">
                <p class="text-sm font-bold text-white">Admin Panel</p>
                <p class="text-xs text-blue-300">{{ \App\Support\Settings::get('campus') }}</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            @foreach ($links as [$route, $pattern, $label, $icon])
                <a href="{{ route($route) }}"
                   @class([
                       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                       'bg-sti-blue text-white' => request()->routeIs($pattern),
                       'hover:bg-white/10 hover:text-white' => ! request()->routeIs($pattern),
                   ])>
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4 text-sm">
            <p class="font-semibold text-white">{{ auth()->user()->name }}</p>
            <p class="truncate text-xs text-blue-300">{{ auth()->user()->email ?? auth()->user()->student_id }}</p>
            <form method="POST" action="{{ route('logout') }}" id="logout-form" class="mt-3">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-white/20 px-3 py-1.5 text-xs font-semibold hover:bg-white/10">Log out</button>
            </form>
        </div>
    </aside>

    <main class="px-4 py-6 lg:ml-64 lg:px-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif

        {{ $slot }}
    </main>

    @include('partials.toast')
</body>
</html>
