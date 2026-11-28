<section id="contact" aria-labelledby="contact-heading" class="border-t border-border bg-surface py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <x-section-heading
            id="contact-heading"
            eyebrow="Contact"
            title="Let's work together"
            intro="Have a role, project or IT support need? Send a message and I'll get back to you."
        />

        <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <div class="space-y-5 rounded-2xl border border-border bg-surface-raised p-6 shadow-sm dark:shadow-none lg:col-span-5">
                <h3 class="text-sm font-semibold uppercase tracking-[0.08em] text-text">
                    Direct Contact
                </h3>

                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Email</dt>
                        <dd class="mt-1 break-all">
                            <a href="mailto:{{ $profile->email }}" class="font-medium text-primary hover:text-primary-hover hover:underline">
                                {{ $profile->email }}
                            </a>
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Phone</dt>
                        <dd class="mt-1">
                            <a href="{{ $profile->telHref() }}" class="font-medium text-primary hover:text-primary-hover hover:underline">
                                {{ $profile->phone }}
                            </a>
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Location</dt>
                        <dd class="mt-1 font-medium text-text">
                            {{ $profile->location }}
                        </dd>
                    </div>
                </dl>

                <p class="border-t border-border pt-4 text-xs text-text-muted">
                    Typically replies within 2 business days.
                </p>
            </div>

            <div class="lg:col-span-7">
                <livewire:contact-form :contact-email="$profile->email" />
            </div>
        </div>
    </div>
</section>
