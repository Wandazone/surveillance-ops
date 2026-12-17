@props(['size' => 'md'])

@php
    $sizeClass = match ($size) {
        'sm' => 'size-8',
        'lg' => 'size-11',
        default => 'size-9',
    };
@endphp

<svg {{ $attributes->merge(['class' => "{$sizeClass} shrink-0", 'aria-hidden' => 'true']) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect width="32" height="32" rx="7" class="fill-accent-solid"/>
    <path d="M7.5 11.5V8.5a1 1 0 0 1 1-1h3M20.5 7.5h3a1 1 0 0 1 1 1v3M24.5 20.5v3a1 1 0 0 1-1 1h-3M11.5 24.5h-3a1 1 0 0 1-1-1v-3" stroke="#93c5fd" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="M7.5 16c2.1-3.4 5.1-5.2 8.5-5.2s6.4 1.8 8.5 5.2c-2.1 3.4-5.1 5.2-8.5 5.2s-6.4-1.8-8.5-5.2Z" stroke="#ffffff" stroke-width="1.9" stroke-linejoin="round"/>
    <circle cx="16" cy="16" r="2.75" fill="#ffffff"/>
    <circle cx="16" cy="16" r="1.1" class="fill-accent-solid"/>
</svg>
