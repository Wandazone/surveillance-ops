@props(['title', 'description' => null])

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div class="min-w-0">
        <h1 class="font-heading text-2xl font-bold leading-tight tracking-tight text-balance text-text-primary">{{ $title }}</h1>
        @if ($description)<p class="mt-1.5 font-body text-[13px] leading-5 text-text-secondary">{{ $description }}</p>@endif
    </div>
    @if (trim($actions ?? '') !== '')
        <div class="flex shrink-0 flex-wrap items-center gap-2.5">{{ $actions }}</div>
    @endif
</div>
