@if (session('status'))
    <div class="mb-5 flex items-center gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-200" role="status">
        <span class="size-2 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span>
        <span>{{ session('status') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 flex items-center gap-2.5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800/60 dark:bg-red-950/50 dark:text-red-200" role="alert">
        <span class="size-2 shrink-0 rounded-full bg-red-500" aria-hidden="true"></span>
        <span>{{ session('error') }}</span>
    </div>
@endif
