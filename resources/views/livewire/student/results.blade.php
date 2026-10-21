<div>
    <a href="{{ route('home') }}" class="text-sm font-medium text-sti-blue hover:underline">&larr; Back</a>
    <div class="mb-6 mt-2">
        <p class="text-xs font-semibold uppercase tracking-widest text-gray-500">Official results</p>
        <h1 class="text-2xl font-bold text-sti-navy">{{ $election->title }}</h1>
        <p class="text-sm text-gray-500">Published {{ $election->results_published_at?->format('M j, Y g:i A') }}</p>
    </div>

    @include('partials.results')
</div>
