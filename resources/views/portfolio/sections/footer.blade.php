<footer class="border-t border-border bg-bg py-10">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 text-sm text-text-muted sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
        <p class="font-medium text-text">
            &copy; {{ now()->year }} {{ $profile->full_name }}
        </p>

        <nav aria-label="Footer navigation" class="flex flex-wrap items-center gap-x-5 gap-y-2">
            @foreach($sections as $section)
                <a href="#{{ $section['id'] }}" class="py-1 hover:text-primary">
                    {{ $section['label'] }}
                </a>
            @endforeach
            <a href="{{ route('cv.download') }}" class="py-1 font-semibold text-primary hover:text-primary-hover">
                Download CV
            </a>
            <a href="#top" class="py-1 hover:text-primary">
                Back to top ↑
            </a>
        </nav>
    </div>
</footer>
