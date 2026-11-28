<section id="skills" aria-labelledby="skills-heading" class="border-t border-border py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <x-section-heading
            id="skills-heading"
            eyebrow="Skills"
            title="Core Competencies"
        />

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($skillsByCategory as $categoryKey => $group)
                <article class="rounded-2xl border border-border bg-surface-raised p-6 shadow-sm dark:shadow-none {{ $loop->last && $skillsByCategory->count() === 3 ? 'md:col-span-2 lg:col-span-1' : '' }}">
                    <h3 class="text-lg font-semibold text-text">
                        {{ $group['label'] }}
                    </h3>

                    <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-text-muted">
                        @foreach($group['skills'] as $skill)
                            <li class="flex items-start gap-2.5">
                                <span aria-hidden="true" class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
                                <span>{{ $skill->name }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </div>
</section>
