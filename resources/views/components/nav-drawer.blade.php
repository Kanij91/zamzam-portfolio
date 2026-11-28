@props(['sections'])
<div
    data-drawer
    aria-hidden="true"
    class="fixed inset-0 z-50 hidden md:hidden"
>
    <div data-drawer-backdrop class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>

    <div
        data-drawer-panel
        role="dialog"
        aria-modal="true"
        aria-label="Mobile navigation"
        class="fixed inset-y-0 right-0 flex w-4/5 max-w-xs flex-col border-l border-border bg-surface-raised p-6 shadow-lg dark:shadow-none"
    >
        <div class="flex items-center justify-between border-b border-border pb-4">
            <span class="text-sm font-semibold text-text">Menu</span>
            <button
                type="button"
                data-drawer-close
                aria-label="Close navigation menu"
                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg border border-border text-text hover:border-primary hover:text-primary"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav aria-label="Mobile sections" class="mt-6 flex flex-1 flex-col gap-1 overflow-y-auto">
            @foreach($sections as $section)
                <a
                    href="#{{ $section['id'] }}"
                    data-drawer-link
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-base font-medium text-text hover:bg-primary-subtle hover:text-primary"
                >
                    {{ $section['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="mt-6 flex flex-col gap-3 border-t border-border pt-5">
            <a
                href="{{ route('cv.download') }}"
                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary transition-colors duration-150 hover:bg-primary-hover motion-reduce:transition-none"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Download CV
            </a>
        </div>
    </div>
</div>
