@props(['title' => 'Sign in'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? 'Sign in' }} · {{ config('app.name', 'SRV Operation') }}</title>
        <script>
            (function () {
                try {
                    var storedTheme = localStorage.getItem('srv_theme');
                    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    if (storedTheme === 'dark' || (!storedTheme && prefersDark)) {
                        document.documentElement.classList.add('dark');
                    }
                } catch (e) {}
            })();
        </script>
        @fonts
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-background text-text-primary antialiased font-body">
        <main class="grid min-h-screen lg:grid-cols-[minmax(320px,0.9fr)_minmax(480px,1.1fr)]">
            <section class="hidden bg-sidebar p-10 text-white lg:flex lg:flex-col lg:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex size-11 items-center justify-center rounded-lg bg-accent-solid text-white shadow-sm" aria-hidden="true">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                            <circle cx="12" cy="13" r="4"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-heading text-[18px] font-bold tracking-tight">SRV Operation</p>
                        <p class="font-body text-xs text-slate-400">Surveillance &amp; Maintenance Operations</p>
                    </div>
                </div>
                <div class="max-w-lg">
                    <p class="font-body text-[11px] font-semibold uppercase tracking-[0.16em] text-orange-400">Enterprise Operations</p>
                    <h1 class="mt-4 font-heading text-4xl font-bold leading-tight tracking-tight">Auditable surveillance operations and maintenance workflows.</h1>
                    <p class="mt-5 max-w-md text-sm leading-7 text-slate-400">Role-based access, independent Security &amp; IT incident workflows, corrective maintenance ticketing, and equipment lifecycle tracking.</p>
                </div>
                <p class="text-xs text-slate-400">SRV Operation · Authorized personnel access only</p>
            </section>
            <section class="relative flex items-center justify-center px-4 py-12 sm:px-8">
                <div class="absolute right-4 top-4 sm:right-8 sm:top-6">
                    <button
                        type="button"
                        data-theme-toggle
                        aria-label="Toggle color theme"
                        class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface px-2.5 py-1.5 text-xs font-medium text-text-secondary shadow-2xs transition hover:bg-surface-muted hover:text-text-primary cursor-pointer"
                    >
                        <svg class="size-4 hidden dark:block text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                        </svg>
                        <svg class="size-4 block dark:hidden text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                        </svg>
                        <span class="hidden sm:inline">Theme</span>
                    </button>
                </div>
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <div class="flex size-10 items-center justify-center rounded-lg bg-accent-solid text-white" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                <circle cx="12" cy="13" r="4"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-semibold text-text-primary">SRV Operation</p>
                            <p class="text-xs text-text-secondary">Surveillance &amp; Maintenance Operations</p>
                        </div>
                    </div>
                    <div class="rounded-lg border border-border bg-surface p-6 shadow-xs sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </section>
        </main>
    </body>
</html>
