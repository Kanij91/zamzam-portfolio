<section aria-labelledby="hero-heading" class="py-16 lg:py-24">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 sm:px-6 md:grid-cols-12 lg:gap-12 lg:px-8">
        <div class="order-2 md:order-1 md:col-span-7">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-primary">
                ICT Professional · {{ $profile->location }}
            </p>

            <h1 id="hero-heading" class="mt-3 text-4xl font-extrabold tracking-tight text-text sm:text-5xl lg:text-[3.5rem] lg:leading-[1.1]">
                {{ $profile->full_name }}
            </h1>

            <p class="mt-3 text-base font-semibold text-text-muted sm:text-lg">
                {{ $profile->headline }}
            </p>

            <p class="mt-4 text-lg font-medium leading-relaxed text-text sm:text-xl">
                {{ $profile->hero_tagline }}
            </p>

            <p class="mt-4 max-w-[65ch] text-base leading-relaxed text-text-muted">
                {{ $profile->hero_lead }}
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <a
                    href="{{ route('cv.download') }}"
                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors duration-150 hover:bg-primary-hover motion-reduce:transition-none sm:w-auto"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Download CV
                </a>

                <a
                    href="#contact"
                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-border bg-surface-raised px-5 py-2.5 text-sm font-semibold text-text transition-colors duration-150 hover:border-primary hover:text-primary motion-reduce:transition-none sm:w-auto"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                    Get in Touch
                </a>
            </div>
        </div>

        <div class="order-1 flex flex-col items-center md:order-2 md:col-span-5 md:items-end">
            @if($profile->avatarUrl())
                <img
                    src="{{ $profile->avatarUrl() }}"
                    alt="Portrait of {{ $profile->full_name }}"
                    class="h-40 w-40 rounded-3xl border border-border object-cover shadow-sm dark:shadow-none sm:h-60 sm:w-60 lg:h-80 lg:w-80"
                >
            @else
                <x-monogram size="hero" label="{{ $profile->full_name }} monogram" />
            @endif
        </div>
    </div>
</section>
