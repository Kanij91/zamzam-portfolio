@php
    $profile = $portfolio->profile;
    $title = $profile->full_name.' — ICT Professional Portfolio';
    $description = 'Zamzam Mohammed, ICT professional in Mombasa, Kenya: hardware & software support, networking, CCTV and SHA records management. Download CV or get in touch.';
    $ogImage = $profile->avatarUrl() ?? asset('favicon.svg');
@endphp

<x-layouts.public :title="$title" :description="$description" :og-image="$ogImage">
    <header id="top" class="sticky top-0 z-40 border-b border-border bg-bg/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="#top" class="inline-flex min-h-[44px] items-center gap-2.5 text-sm font-bold tracking-tight text-text hover:text-primary">
                <x-monogram size="nav" label="{{ $profile->full_name }} monogram" />
                <span class="truncate">{{ $profile->full_name }}</span>
            </a>

            <nav aria-label="Primary navigation" class="hidden items-center md:flex md:gap-3 lg:gap-5">
                @foreach($portfolio->sections as $section)
                    <a
                        href="#{{ $section['id'] }}"
                        class="whitespace-nowrap py-2 text-sm font-medium text-text-muted transition-colors duration-150 hover:text-primary motion-reduce:transition-none"
                    >
                        {{ $section['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <x-theme-toggle />

                <a
                    href="{{ route('cv.download') }}"
                    class="hidden min-h-[44px] items-center gap-2 whitespace-nowrap rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary transition-colors duration-150 hover:bg-primary-hover motion-reduce:transition-none md:inline-flex"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Download CV
                </a>

                <button
                    type="button"
                    data-drawer-open
                    aria-expanded="false"
                    aria-label="Open navigation menu"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-border bg-surface-raised text-text hover:border-primary hover:text-primary md:hidden"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <x-nav-drawer :sections="$portfolio->sections" />

    <main id="main-content">
        @include('portfolio.sections.hero', ['profile' => $profile])

        @include('portfolio.sections.profile', ['profile' => $profile])

        @if($portfolio->skillsByCategory->isNotEmpty())
            @include('portfolio.sections.skills', ['skillsByCategory' => $portfolio->skillsByCategory])
        @endif

        @if($portfolio->experiences->isNotEmpty())
            @include('portfolio.sections.experience', ['experiences' => $portfolio->experiences])
        @endif

        @if($portfolio->projects->isNotEmpty())
            @include('portfolio.sections.projects', ['projects' => $portfolio->projects])
        @endif

        @if($portfolio->education->isNotEmpty() || $portfolio->interests !== [])
            <section class="border-t border-border bg-surface py-16 lg:py-24">
                <div class="mx-auto grid max-w-6xl gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:gap-10 lg:px-8">
                    @if($portfolio->education->isNotEmpty())
                        <div class="{{ $portfolio->interests !== [] ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                            @include('portfolio.sections.education', ['education' => $portfolio->education])
                        </div>
                    @endif

                    @if($portfolio->interests !== [])
                        <div class="{{ $portfolio->education->isNotEmpty() ? 'lg:col-span-5' : 'lg:col-span-12' }}">
                            @include('portfolio.sections.interests', ['interests' => $portfolio->interests])
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if($portfolio->referees->isNotEmpty())
            @include('portfolio.sections.referees', ['referees' => $portfolio->referees])
        @endif

        @include('portfolio.sections.contact', ['profile' => $profile])
    </main>

    @include('portfolio.sections.footer', [
        'profile' => $profile,
        'sections' => $portfolio->sections,
    ])
</x-layouts.public>
