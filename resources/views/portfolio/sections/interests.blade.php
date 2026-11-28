<div id="interests" aria-labelledby="interests-heading">
    <x-section-heading
        id="interests-heading"
        eyebrow="Interests"
        title="Personal Interests"
    />

    <div class="rounded-2xl border border-border bg-surface-raised p-6 shadow-sm dark:shadow-none">
        <ul class="space-y-3 text-sm leading-relaxed text-text">
            @foreach($interests as $interest)
                <li class="flex items-start gap-3">
                    <span aria-hidden="true" class="mt-2 h-2 w-2 shrink-0 rounded-full bg-primary"></span>
                    <span>{{ $interest }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</div>
