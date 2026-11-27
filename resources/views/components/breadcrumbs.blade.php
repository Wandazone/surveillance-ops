@props(['items' => []])

@if (count($items))
    <nav aria-label="Breadcrumb" class="mb-3 text-sm text-text-secondary">
        <ol class="flex flex-wrap items-center gap-2">
            @foreach ($items as $label => $url)
                <li class="flex items-center gap-2">
                    @if (! $loop->first)<span aria-hidden="true">/</span>@endif
                    @if ($url)
                        <a class="hover:text-text-primary transition-colors" href="{{ $url }}">{{ $label }}</a>
                    @else
                        <span aria-current="page" class="font-medium text-text-primary">{{ $label }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
