@props([
    'id' => 'crud-header',
    'icon' => 'fas fa-folder',
    'title' => null,
    'breadcrumbs' => [],
])

@php
    if (
        is_array($breadcrumbs)
        && count($breadcrumbs) === 2
        && ($breadcrumbs[0]['url'] ?? null) === '#'
        && auth()->user() instanceof \Modules\PkgAutorisation\Models\User
    ) {
        $breadcrumbs = app(\Modules\Core\Services\MenuItemService::class)
            ->resolveCurrentBreadcrumb(auth()->user()) ?? $breadcrumbs;
    }
@endphp

<section id="{{ $id }}" class="mb-4">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm"
                  style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text); border: 1px solid var(--aui-brand-soft-border);">
                <i class="{{ $icon }}"></i>
            </span>
            <h1 class="truncate text-lg font-semibold tracking-tight" style="color: var(--aui-text);">
                {!! $title ?? __('Titre par défaut') !!}
            </h1>
        </div>

        @if (!empty($breadcrumbs))
            <nav aria-label="Fil d'Ariane" class="shrink-0">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--aui-text-muted);">
                    @foreach ($breadcrumbs as $breadcrumb)
                        @if (!$loop->first)
                            <li aria-hidden="true" class="opacity-60">
                                <i class="fas fa-chevron-right text-[10px]"></i>
                            </li>
                        @endif
                        @if ($loop->last)
                            <li class="font-medium" style="color: var(--aui-text-secondary);">
                                {{ $breadcrumb['label'] }}
                            </li>
                        @else
                            <li>
                                <a href="{{ $breadcrumb['url'] ?? '#' }}"
                                   class="transition-colors hover:underline"
                                   style="color: var(--aui-text-muted);">
                                    {{ $breadcrumb['label'] }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
</section>
