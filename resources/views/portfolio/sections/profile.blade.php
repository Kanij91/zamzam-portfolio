<section id="about" aria-labelledby="about-heading" class="border-t border-border bg-surface py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <x-section-heading
            id="about-heading"
            eyebrow="About"
            title="Professional Profile"
        />

        <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <div class="space-y-4 text-base leading-[1.75] text-text-muted lg:col-span-7">
                @foreach($profile->aboutParagraphs() as $paragraph)
                    <p class="max-w-[65ch]">{{ $paragraph }}</p>
                @endforeach
            </div>

            <aside aria-label="Quick contact facts" class="rounded-2xl border border-border bg-surface-raised p-6 shadow-sm dark:shadow-none lg:col-span-5">
                <h3 class="text-sm font-semibold uppercase tracking-[0.08em] text-text">
                    Quick Facts
                </h3>

                <dl class="mt-4 space-y-4 text-sm">
                    <div class="flex items-start gap-3">
                        <dt class="sr-only">Location</dt>
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                        </svg>
                        <dd class="font-medium text-text">{{ $profile->location }}</dd>
                    </div>

                    <div class="flex items-start gap-3">
                        <dt class="sr-only">Email</dt>
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                        <dd class="min-w-0 break-all">
                            <a href="mailto:{{ $profile->email }}" class="font-medium text-primary hover:text-primary-hover hover:underline">
                                {{ $profile->email }}
                            </a>
                        </dd>
                    </div>

                    <div class="flex items-start gap-3">
                        <dt class="sr-only">Phone</dt>
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                        </svg>
                        <dd>
                            <a href="{{ $profile->telHref() }}" class="font-medium text-primary hover:text-primary-hover hover:underline">
                                {{ $profile->phone }}
                            </a>
                        </dd>
                    </div>
                </dl>
            </aside>
        </div>
    </div>
</section>
