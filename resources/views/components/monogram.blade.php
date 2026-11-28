@props([
    'size' => 'hero',
    'label' => 'Zamzam Mohammed monogram',
])
@php
    $classes = match ($size) {
        'nav' => 'h-9 w-9 rounded-lg text-xs font-extrabold tracking-wide',
        'card' => 'h-full w-full rounded-xl text-3xl font-extrabold tracking-wider',
        default => 'h-40 w-40 sm:h-60 sm:w-60 lg:h-80 lg:w-80 rounded-3xl text-5xl sm:text-6xl lg:text-7xl font-extrabold tracking-wider',
    };
@endphp
<div role="img" aria-label="{{ $label }}" {{ $attributes->class(['zm-monogram inline-flex shrink-0 select-none items-center justify-center shadow-sm dark:shadow-none', $classes]) }}>
    ZM
</div>
