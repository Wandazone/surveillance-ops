@php
    if (! app()->environment('local', 'testing') && ! config('app.debug')) {
        return;
    }

    $currentUser = auth()->user();
    $originalAdminId = session('dev_original_admin_id');
    $isImpersonating = $originalAdminId && $originalAdminId !== $currentUser?->id;

    $adminUser = \App\Models\User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Administrator', 'SRV Engineer', 'Supervisor']))->first();
    $operators = \App\Models\User::whereHas('roles', fn ($q) => $q->where('name', 'Operator CCTV'))->orderBy('email')->get();
    $technicians = \App\Models\User::whereHas('roles', fn ($q) => $q->where('name', 'Technician'))->orderBy('email')->get();
@endphp

<div class="flex items-center gap-1.5" id="dev-role-switcher">
    {{-- Direct 1-Click Persona Pills (Visible on large screens) --}}
    <div class="hidden xl:flex items-center gap-1 bg-slate-100/90 dark:bg-slate-800/90 p-0.5 rounded-lg border border-slate-200/90 dark:border-slate-700 text-xs">
        <span class="px-2 py-0.5 text-[10px] font-bold tracking-wider text-slate-500 uppercase flex items-center gap-1">
            <svg class="size-3 text-amber-500 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.381z" clip-rule="evenodd"/>
            </svg>
            Dev
        </span>

        @if ($adminUser)
            <form method="POST" action="{{ route('dev.switch-user', $adminUser) }}" class="inline">
                @csrf
                <button type="submit" @class([
                    'px-2 py-1 rounded font-medium transition text-[11px] flex items-center gap-1 cursor-pointer',
                    'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-400 font-semibold shadow-xs border border-amber-300 dark:border-amber-700' => $currentUser?->id === $adminUser->id,
                    'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white/60' => $currentUser?->id !== $adminUser->id,
                ]) title="Beralih ke Admin ({{ $adminUser->email }})">
                    🛡️ Admin
                </button>
            </form>
        @endif

        @if ($operators->isNotEmpty())
            <form method="POST" action="{{ route('dev.switch-user', $operators->first()) }}" class="inline">
                @csrf
                <button type="submit" @class([
                    'px-2 py-1 rounded font-medium transition text-[11px] flex items-center gap-1 cursor-pointer',
                    'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 font-semibold shadow-xs border border-blue-300 dark:border-blue-700' => $currentUser?->id === $operators->first()->id,
                    'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white/60' => $currentUser?->id !== $operators->first()->id,
                ]) title="Beralih ke Operator Team A ({{ $operators->first()->email }})">
                    📹 Opr A
                </button>
            </form>
        @endif

        @if ($technicians->isNotEmpty())
            <form method="POST" action="{{ route('dev.switch-user', $technicians->first()) }}" class="inline">
                @csrf
                <button type="submit" @class([
                    'px-2 py-1 rounded font-medium transition text-[11px] flex items-center gap-1 cursor-pointer',
                    'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 font-semibold shadow-xs border border-emerald-300 dark:border-emerald-700' => $currentUser?->id === $technicians->first()->id,
                    'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white/60' => $currentUser?->id !== $technicians->first()->id,
                ]) title="Beralih ke Teknisi A ({{ $technicians->first()->email }})">
                    🔧 Tech A
                </button>
            </form>
        @endif
    </div>

    {{-- Dropdown Details (Available on all screens) --}}
    <details class="relative">
        <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-amber-300/80 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-900 shadow-xs hover:bg-amber-100 transition dark:border-amber-700/60 dark:bg-amber-950/40 dark:text-amber-300 [&::-webkit-details-marker]:hidden">
            <svg class="size-3.5 text-amber-600 dark:text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.381z" clip-rule="evenodd"/>
            </svg>
            <span class="max-w-[120px] truncate sm:max-w-none">
                {{ $currentUser?->getRoleNames()->first() ?? 'Dev Role' }}
            </span>
            <svg class="size-3 text-amber-700 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </summary>

        <div class="absolute right-0 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-2xl dark:border-slate-700 dark:bg-slate-900 z-50">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Dev Role Switcher</p>
                    <p class="text-[11px] text-slate-500">Ganti sesi aktif seketika tanpa logout</p>
                </div>
                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-900 dark:text-amber-200">LOCAL</span>
            </div>

            @if ($isImpersonating)
                <div class="my-2.5 p-2 rounded-lg bg-orange-50 border border-orange-200 dark:bg-orange-950/40 dark:border-orange-800">
                    <p class="text-[11px] font-medium text-orange-800 dark:text-orange-300">
                        ⚡ Sedang impersonate dari Admin.
                    </p>
                    <form method="POST" action="{{ route('dev.restore-user') }}" class="mt-1.5">
                        @csrf
                        <button type="submit" class="w-full rounded bg-accent-solid px-2 py-1.5 text-xs font-semibold text-white hover:bg-accent-solid-hover transition cursor-pointer">
                            ↩ Kembali ke Akun Admin
                        </button>
                    </form>
                </div>
            @endif

            <div class="mt-2 space-y-3 max-h-80 overflow-y-auto pr-1">
                {{-- Admin Section --}}
                @if ($adminUser)
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Supervisor / Administrator</p>
                        <form method="POST" action="{{ route('dev.switch-user', $adminUser) }}" class="mt-1">
                            @csrf
                            <button type="submit" @class([
                                'w-full flex items-center justify-between p-2 rounded-lg text-left text-xs transition cursor-pointer',
                                'bg-amber-50 text-amber-900 border border-amber-300 font-semibold dark:bg-amber-950/50 dark:text-amber-200 dark:border-amber-800' => $currentUser?->id === $adminUser->id,
                                'text-slate-700 hover:bg-slate-50 border border-transparent dark:text-slate-300 dark:hover:bg-slate-800' => $currentUser?->id !== $adminUser->id,
                            ])>
                                <div>
                                    <div class="font-medium">🛡️ {{ $adminUser->name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $adminUser->email }}</div>
                                </div>
                                @if ($currentUser?->id === $adminUser->id)
                                    <span class="size-2 rounded-full bg-amber-500"></span>
                                @endif
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Operator CCTV Section --}}
                @if ($operators->isNotEmpty())
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Operator CCTV (4 Tim Shift)</p>
                        <div class="mt-1 space-y-1">
                            @foreach ($operators as $opr)
                                <form method="POST" action="{{ route('dev.switch-user', $opr) }}">
                                    @csrf
                                    <button type="submit" @class([
                                        'w-full flex items-center justify-between p-1.5 px-2 rounded-lg text-left text-xs transition cursor-pointer',
                                        'bg-blue-50 text-blue-900 border border-blue-300 font-semibold dark:bg-blue-950/50 dark:text-blue-200 dark:border-blue-800' => $currentUser?->id === $opr->id,
                                        'text-slate-700 hover:bg-slate-50 border border-transparent dark:text-slate-300 dark:hover:bg-slate-800' => $currentUser?->id !== $opr->id,
                                    ])>
                                        <div>
                                            <div class="font-medium">📹 {{ $opr->name }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $opr->email }}</div>
                                        </div>
                                        @if ($currentUser?->id === $opr->id)
                                            <span class="size-2 rounded-full bg-blue-500"></span>
                                        @endif
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Technicians Section --}}
                @if ($technicians->isNotEmpty())
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Technicians (Lapangan)</p>
                        <div class="mt-1 space-y-1">
                            @foreach ($technicians as $tech)
                                <form method="POST" action="{{ route('dev.switch-user', $tech) }}">
                                    @csrf
                                    <button type="submit" @class([
                                        'w-full flex items-center justify-between p-1.5 px-2 rounded-lg text-left text-xs transition cursor-pointer',
                                        'bg-emerald-50 text-emerald-900 border border-emerald-300 font-semibold dark:bg-emerald-950/50 dark:text-emerald-200 dark:border-emerald-800' => $currentUser?->id === $tech->id,
                                        'text-slate-700 hover:bg-slate-50 border border-transparent dark:text-slate-300 dark:hover:bg-slate-800' => $currentUser?->id !== $tech->id,
                                    ])>
                                        <div>
                                            <div class="font-medium">🔧 {{ $tech->name }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $tech->email }}</div>
                                        </div>
                                        @if ($currentUser?->id === $tech->id)
                                            <span class="size-2 rounded-full bg-emerald-500"></span>
                                        @endif
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </details>
</div>

