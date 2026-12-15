<x-layouts.guest title="Login">
    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-accent-text">Secure access</p>
    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-text-primary">Welcome back</h2>
    <p class="mt-2 text-[13px] text-text-secondary">Use your organization account to continue.</p>

    <form class="mt-6 space-y-5" method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-validation-errors />

        <div>
            <label class="text-[13px] font-medium text-text-primary" for="email">Email</label>
            <input class="mt-2 w-full rounded-md border border-border bg-surface-muted px-3 py-2.5 text-[13px] text-text-primary outline-none transition focus:border-accent focus:bg-surface focus:ring-2 focus:ring-accent/20" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>

        <div>
            <label class="text-[13px] font-medium text-text-primary" for="password">Password</label>
            <input class="mt-2 w-full rounded-md border border-border bg-surface-muted px-3 py-2.5 text-[13px] text-text-primary outline-none transition focus:border-accent focus:bg-surface focus:ring-2 focus:ring-accent/20" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>

        <label class="flex items-center gap-2 text-[13px] text-text-secondary">
            <input class="rounded border-border text-accent focus:ring-accent" name="remember" type="checkbox" value="1">
            Remember me
        </label>

        <button class="w-full rounded-md bg-accent-solid px-4 py-2.5 text-[13px] font-semibold text-white shadow-sm shadow-orange-950/20 transition-colors hover:bg-accent-solid-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring/40 cursor-pointer" type="submit">Login</button>
    </form>

    @if (app()->environment('local', 'testing') || config('app.debug'))
        <div class="mt-8 pt-5 border-t border-border">
            <div class="flex items-center justify-between text-xs font-semibold text-text-primary">
                <span class="flex items-center gap-1.5 text-amber-700 dark:text-amber-400">
                    <svg class="size-4 text-amber-500 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.381z" clip-rule="evenodd"/>
                    </svg>
                    Dev Quick Login (1-Klik Tanpa Password)
                </span>
                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300">LOCAL</span>
            </div>
            <p class="mt-1 text-[11px] text-text-secondary">Pilih role untuk langsung masuk ke sesi pengujian:</p>
            <div class="mt-3 grid grid-cols-3 gap-2">
                <form method="POST" action="{{ route('dev.switch-role', 'admin') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-md bg-amber-50 dark:bg-amber-950/50 px-2 py-2 text-center text-xs font-semibold text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800 shadow-xs hover:bg-amber-100 dark:hover:bg-amber-900/60 transition cursor-pointer" title="Login sebagai Administrator / Supervisor">
                        🛡️ Admin
                    </button>
                </form>
                <form method="POST" action="{{ route('dev.switch-role', 'operator-a') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-md bg-blue-50 dark:bg-blue-950/50 px-2 py-2 text-center text-xs font-semibold text-blue-800 dark:text-blue-300 border border-blue-300 dark:border-blue-800 shadow-xs hover:bg-blue-100 dark:hover:bg-blue-900/60 transition cursor-pointer" title="Login sebagai Operator CCTV Team A">
                        📹 Opr A
                    </button>
                </form>
                <form method="POST" action="{{ route('dev.switch-role', 'technician-a') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-md bg-emerald-50 dark:bg-emerald-950/50 px-2 py-2 text-center text-xs font-semibold text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800 shadow-xs hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition cursor-pointer" title="Login sebagai Teknisi A">
                        🔧 Tech A
                    </button>
                </form>
            </div>
        </div>
    @endif
</x-layouts.guest>
