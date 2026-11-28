<section id="referees" aria-labelledby="referees-heading" class="border-t border-border py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <x-section-heading
            id="referees-heading"
            eyebrow="Referees"
            title="Professional References"
        />

        <div class="grid gap-6 md:grid-cols-2">
            @foreach($referees as $referee)
                <article class="rounded-2xl border border-border bg-surface-raised p-6 shadow-sm dark:shadow-none">
                    <h3 class="text-lg font-semibold text-text">
                        {{ $referee->name }}
                    </h3>
                    <p class="mt-1 text-sm font-medium text-text-muted">
                        {{ $referee->position }}
                    </p>
                </article>
            @endforeach
        </div>

        <div class="mt-6 flex flex-col gap-3 rounded-xl border border-border bg-surface px-5 py-4 text-sm text-text-muted sm:flex-row sm:items-center sm:justify-between">
            <p>Direct contact details available upon request or via the downloadable CV.</p>
            <a
                href="{{ route('cv.download') }}"
                class="inline-flex min-h-[44px] shrink-0 items-center gap-1.5 font-semibold text-primary hover:text-primary-hover hover:underline"
            >
                Download CV
            </a>
        </div>
    </div>
</section>
