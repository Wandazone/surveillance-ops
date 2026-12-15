@props(['breadcrumbs' => []])

<header id="app-top-header" class="fixed left-0 right-0 top-0 z-30 flex h-16 items-center justify-between border-b border-border bg-surface/95 px-4 text-text-primary backdrop-blur transition-[left] duration-200 sm:px-6 lg:left-64 lg:px-8">
    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
        <button data-sidebar-open class="rounded-md p-2 text-text-secondary hover:bg-surface-muted hover:text-text-primary lg:hidden cursor-pointer" type="button" aria-label="Open navigation">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
        </button>

        <button
            data-sidebar-collapse
            class="hidden rounded-md p-2 text-text-secondary hover:bg-surface-muted hover:text-text-primary lg:inline-flex cursor-pointer"
            type="button"
            aria-label="Toggle sidebar"
            aria-expanded="true"
            title="Collapse or expand sidebar"
        >
            <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <rect x="3" y="3" width="18" height="18" rx="2"/>
                <path d="M9 3v18"/>
            </svg>
        </button>

        <nav aria-label="Breadcrumb" class="hidden items-center gap-2 truncate font-body text-[13px] sm:flex">
            <a href="{{ route('dashboard') }}" class="font-heading font-bold text-text-primary hover:text-accent-text transition-colors">SRV Operation</a>
            @foreach ($breadcrumbs as $label => $url)
                <svg class="size-3.5 shrink-0 text-text-secondary/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                @if ($url)
                    <a class="truncate text-text-secondary hover:text-accent-text transition-colors" href="{{ $url }}">{{ $label }}</a>
                @else
                    <span class="truncate font-medium text-accent-text" aria-current="page">{{ $label }}</span>
                @endif
            @endforeach
        </nav>
        <span class="font-heading font-bold text-text-primary sm:hidden">SRV Operation</span>
    </div>

    <div class="flex items-center gap-2 sm:gap-3">
        <label class="relative hidden items-center md:flex">
            <span class="sr-only">Search operations</span>
            <svg class="pointer-events-none absolute left-3 size-[17px] text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input class="w-64 xl:w-72 rounded-md border border-border bg-surface-muted py-1.5 pl-9 pr-4 text-[13px] text-text-primary outline-none placeholder:text-text-secondary/70 focus:border-accent focus:ring-2 focus:ring-accent/20" type="search" placeholder="Search work orders, incidents, or assets…" disabled title="Global search will be enabled in a later phase">
        </label>

        <button
            type="button"
            data-theme-toggle
            aria-label="Toggle color theme"
            aria-pressed="false"
            title="Switch between Light and Dark theme"
            class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface-muted/70 px-2.5 py-1.5 text-xs font-medium text-text-secondary transition hover:bg-surface-muted hover:text-text-primary cursor-pointer"
        >
            <svg class="size-4 hidden dark:block text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
            </svg>
            <svg class="size-4 block dark:hidden text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
            </svg>
            <span class="hidden lg:inline dark:hidden">Light</span>
            <span class="hidden dark:lg:inline">Dark</span>
        </button>

        <x-dev-role-switcher />

        <details class="relative">
            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-md p-1 hover:bg-surface-muted [&::-webkit-details-marker]:hidden" aria-label="User account menu">
                <span class="flex size-9 items-center justify-center rounded-md bg-accent-solid text-sm font-semibold text-white">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                <span class="hidden max-w-32 text-left lg:block">
                    <span class="block truncate text-xs font-semibold text-text-primary">{{ auth()->user()->name }}</span>
                    <span class="block truncate text-[10px] text-text-secondary">{{ auth()->user()->getRoleNames()->join(', ') ?: 'No role assigned' }}</span>
                </span>
            </summary>
            <div class="absolute right-0 mt-2 w-64 rounded-lg border border-border bg-surface p-3 shadow-xl">
                <p class="truncate text-sm font-semibold text-text-primary">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 truncate text-xs text-text-secondary">{{ auth()->user()->email }}</p>
                <div class="my-3 border-t border-border"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm font-medium text-text-primary hover:bg-surface-muted cursor-pointer" type="submit">
                        <svg class="size-4 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/></svg>
                        Logout
                    </button>
                </form>
            </div>
        </details>
    </div>
</header>
