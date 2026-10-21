@props(['light' => false])

@if ($logoUrl = \App\Support\Settings::logoUrl())
    <img src="{{ $logoUrl }}" alt="{{ \App\Support\Settings::get('school_name') }} logo" {{ $attributes->merge(['class' => 'h-10 w-auto']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center text-xl font-extrabold tracking-tight '.($light ? 'text-white' : 'text-sti-blue')]) }}>
        <span class="mr-1 rounded bg-sti-yellow px-1.5 text-sti-navy">STI</span>College
    </span>
@endif
