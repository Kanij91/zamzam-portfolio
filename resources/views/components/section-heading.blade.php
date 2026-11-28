@props([
    'eyebrow',
    'title',
    'intro' => null,
    'id' => null,
])
<div class="mb-10 max-w-2xl">
    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-primary">
        {{ $eyebrow }}
    </p>
    <h2 @if($id) id="{{ $id }}" @endif class="mt-2 text-2xl font-bold tracking-tight text-text sm:text-3xl">
        {{ $title }}
    </h2>
    @if($intro)
        <p class="mt-3 text-base leading-relaxed text-text-muted">
            {{ $intro }}
        </p>
    @endif
</div>
