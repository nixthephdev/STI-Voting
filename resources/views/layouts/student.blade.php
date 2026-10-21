<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-gray-100 font-sans text-gray-900 antialiased">
    <header class="no-print bg-sti-navy text-white shadow">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="rounded-lg bg-white p-1.5"><x-logo class="h-7 w-auto text-base" /></span>
                <span class="hidden text-sm font-semibold sm:block">Online Voting System</span>
            </a>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden text-right leading-tight sm:block">
                    <span class="block font-semibold">{{ auth()->user()->name }}</span>
                    <span class="block text-xs text-blue-200">{{ auth()->user()->student_id }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}" id="logout-form">
                    @csrf
                    <button type="submit" class="rounded-lg border border-white/30 px-3 py-1.5 text-xs font-semibold hover:bg-white/10">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-6">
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
