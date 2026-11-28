@props([
    'title',
    'subtitle' => null,
    'period' => null,
    'isLast' => false,
])
<li class="relative pl-8 {{ $isLast ? '' : 'pb-8' }}">
    @if(! $isLast)
        <span aria-hidden="true" class="absolute top-2.5 left-[7px] bottom-0 w-px bg-border"></span>
    @endif
    <span aria-hidden="true" class="absolute top-1.5 left-0 h-4 w-4 rounded-full border-2 border-primary bg-primary-subtle"></span>

    <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
        <h3 class="text-lg font-semibold text-text">
            {{ $title }}
        </h3>
        @if($period)
            <span class="text-sm font-medium text-primary">
                {{ $period }}
            </span>
        @endif
    </div>

    @if($subtitle)
        <p class="mt-1 text-sm font-medium text-text-muted">
            {{ $subtitle }}
        </p>
    @endif

    @if($slot->isNotEmpty())
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</li>
