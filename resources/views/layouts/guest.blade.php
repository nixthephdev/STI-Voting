<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-gray-100 font-sans text-gray-900 antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <section class="relative flex flex-col justify-center overflow-hidden bg-sti-blue px-6 py-10 text-white lg:w-1/2 lg:px-16">
            <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-sti-yellow/20"></div>
            <div class="absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-sti-navy/40"></div>

            <div class="relative">
                <div class="inline-flex rounded-xl bg-white p-3 shadow-lg">
                    <x-logo class="h-12 w-auto" />
                </div>
                <h1 class="mt-6 text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">
                    STI Online<br class="hidden lg:block"> <span class="text-sti-yellow">Voting System</span>
                </h1>
                <p class="mt-4 max-w-md text-sm text-blue-100 sm:text-base">
                    Cast your vote for the Supreme Student Government securely from any device.
                    One student, one ballot. Your vote is secret.
                </p>
                <p class="mt-6 text-xs font-semibold uppercase tracking-widest text-blue-200">
                    {{ \App\Support\Settings::get('campus') }}
                </p>
            </div>
        </section>

        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-md">
                <div class="card p-6 sm:p-8">
                    {{ $slot }}
                </div>
                <p class="mt-6 text-center text-xs text-gray-500">&copy; {{ date('Y') }} {{ \App\Support\Settings::get('school_name') }} · Commission on Elections</p>
            </div>
        </main>
    </div>
</body>
</html>
