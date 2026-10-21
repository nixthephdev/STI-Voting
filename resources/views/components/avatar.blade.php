@props(['candidate', 'size' => 'h-14 w-14'])

@if ($url = $candidate->photoUrl())
    <img src="{{ $url }}" alt="{{ $candidate->name }}" loading="lazy" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover ring-2 ring-white shadow"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size inline-flex shrink-0 items-center justify-center rounded-full bg-sti-blue font-bold text-white ring-2 ring-white shadow"]) }}>{{ $candidate->initials() }}</span>
@endif
