@props([
    'icon' => 'fas fa-inbox',
    'title' => 'Aucune donnée disponible',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-lg border border-dashed px-6 py-10 text-center']) }}
     style="border-color: var(--aui-border-strong); background-color: var(--aui-surface-subtle);">
    <span class="inline-flex h-11 w-11 items-center justify-center rounded-full border text-base"
          style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-muted);">
        <i class="{{ $icon }}"></i>
    </span>
    <p class="mt-3 text-sm font-semibold" style="color: var(--aui-text);">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-md text-xs" style="color: var(--aui-text-muted);">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
