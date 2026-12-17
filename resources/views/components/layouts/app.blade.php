@props(['title' => 'Workspace', 'breadcrumbs' => []])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? 'Workspace' }} · {{ config('app.name', 'SRV Operation') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v=2">
        <script>
            (function () {
                try {
                    var storedTheme = localStorage.getItem('srv_theme');
                    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    if (storedTheme === 'dark' || (!storedTheme && prefersDark)) {
                        document.documentElement.classList.add('dark');
                    }
                    if (localStorage.getItem('srv_sidebar_collapsed') === 'true') {
                        document.documentElement.classList.add('sidebar-collapsed');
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
    <body class="bg-background text-text-primary antialiased font-body">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-accent-solid focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-white focus:shadow-lg">
            Skip to main content
        </a>
        <div class="min-h-screen">
            <x-sidebar />
            <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-slate-950/50 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>
            <div id="app-main-wrapper" class="min-w-0 transition-[padding] duration-200 lg:pl-64">
                <x-top-header :breadcrumbs="$breadcrumbs" />
                <main id="main-content" class="min-h-screen px-4 pb-8 pt-24 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-[1440px]">
                        @if (session('dev_original_admin_id') && session('dev_original_admin_id') !== auth()->id())
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-300 bg-amber-50/90 px-4 py-2.5 text-xs text-amber-950 shadow-xs dark:border-amber-700/60 dark:bg-amber-950/40 dark:text-amber-200">
                                <div class="flex items-center gap-2">
                                    <span class="flex size-2 rounded-full bg-amber-500 ring-4 ring-amber-200 dark:ring-amber-900"></span>
                                    <span>
                                        <strong>Mode Simulasi Role:</strong> Anda sedang beroperasi sebagai <strong>{{ auth()->user()?->name }}</strong> (<span class="font-mono text-[11px]">{{ auth()->user()?->getRoleNames()->join(', ') }}</span>). Seluruh transaksi dicatat atas nama user ini.
                                    </span>
                                </div>
                                <form method="POST" action="{{ route('dev.restore-user') }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-md bg-amber-600 px-3 py-1 font-semibold text-white shadow-xs hover:bg-amber-700 transition cursor-pointer">
                                        ↩ Kembali ke Admin
                                    </button>
                                </form>
                            </div>
                        @endif
                        <x-flash-messages />
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
