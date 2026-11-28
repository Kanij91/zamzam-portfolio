@use('Illuminate\Support\Facades\Storage')
<section id="projects" aria-labelledby="projects-heading" class="border-t border-border py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <x-section-heading
            id="projects-heading"
            eyebrow="Projects"
            title="Selected Work"
        />

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($projects as $project)
                <article class="flex flex-col overflow-hidden rounded-2xl border border-border bg-surface-raised shadow-sm dark:shadow-none">
                    <div class="aspect-video w-full overflow-hidden border-b border-border bg-surface p-2">
                        @if(filled($project->image_path))
                            <img
                                src="{{ Storage::disk('public')->url($project->image_path) }}"
                                alt="{{ $project->title }}"
                                class="h-full w-full rounded-xl object-cover"
                            >
                        @else
                            <x-monogram size="card" label="{{ $project->title }} monogram" />
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col p-6">
                        <h3 class="text-lg font-semibold text-text">
                            {{ $project->title }}
                        </h3>

                        <p class="mt-2 flex-1 text-sm leading-relaxed text-text-muted">
                            {{ $project->description }}
                        </p>

                        @if(is_array($project->tags) && $project->tags !== [])
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($project->tags as $tag)
                                    <x-chip>{{ $tag }}</x-chip>
                                @endforeach
                            </div>
                        @endif

                        @if(filled($project->url))
                            <div class="mt-5 pt-2">
                                <a
                                    href="{{ $project->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-hover hover:underline"
                                >
                                    View project
                                    <span aria-hidden="true">↗</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
