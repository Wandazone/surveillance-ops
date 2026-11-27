@props(['title', 'description' => null])

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div>
        <h1 class="font-heading text-2xl font-bold tracking-tight text-text-primary">{{ $title }}</h1>
        @if ($description)<p class="mt-1 font-body text-[13px] text-text-secondary">{{ $description }}</p>@endif
    </div>
    @if (trim($actions ?? '') !== '')
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
