<section id="experience" aria-labelledby="experience-heading" class="border-t border-border bg-surface py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <x-section-heading
            id="experience-heading"
            eyebrow="Experience"
            title="Practical Experience"
        />

        <ol class="max-w-3xl">
            @foreach($experiences as $experience)
                <x-timeline-item
                    :title="$experience->title"
                    :subtitle="filled($experience->organisation) ? $experience->organisation : null"
                    :period="filled($experience->period_label) ? $experience->period_label : null"
                    :is-last="$loop->last"
                >
                    @if(is_array($experience->duties) && $experience->duties !== [])
                        <ul class="space-y-2 text-sm leading-relaxed text-text-muted">
                            @foreach($experience->duties as $duty)
                                <li class="flex items-start gap-2.5">
                                    <span aria-hidden="true" class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
                                    <span>{{ $duty }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-timeline-item>
            @endforeach
        </ol>
    </div>
</section>
