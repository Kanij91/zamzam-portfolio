<x-layouts.public title="Page Not Found — Zamzam Mohammed">
    <main id="main-content" class="flex min-h-screen items-center justify-center px-4 py-16">
        <div class="max-w-md text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-primary">404</p>
            <h1 class="mt-2 text-3xl font-bold text-text">Page not found</h1>
            <p class="mt-3 text-base text-text-muted">
                The page you are looking for does not exist or has been moved.
            </p>
            <a href="{{ route('home') }}" class="mt-6 inline-flex min-h-[44px] items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                Back to portfolio
            </a>
        </div>
    </main>
</x-layouts.public>
