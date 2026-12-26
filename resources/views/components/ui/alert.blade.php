@props([
    'tone' => 'info', // info | success | amber | warning | danger | neutral
    'title' => null,
    'icon' => null,
    'dismissible' => false,
])

@php
    $toneMap = [
        'info'    => ['bg' => 'var(--aui-status-info-soft)', 'border' => 'var(--aui-status-info-border)', 'text' => 'var(--aui-status-info-text)', 'icon' => 'fas fa-info-circle'],
        'success' => ['bg' => 'var(--aui-status-success-soft)', 'border' => 'var(--aui-status-success-border)', 'text' => 'var(--aui-status-success-text)', 'icon' => 'fas fa-check-circle'],
        'amber'   => ['bg' => 'var(--aui-status-amber-soft)', 'border' => 'var(--aui-status-amber-border)', 'text' => 'var(--aui-status-amber-text)', 'icon' => 'fas fa-exclamation-triangle'],
        'warning' => ['bg' => 'var(--aui-status-warning-soft)', 'border' => 'var(--aui-status-warning-border)', 'text' => 'var(--aui-status-warning-text)', 'icon' => 'fas fa-exclamation-circle'],
        'danger'  => ['bg' => 'var(--aui-status-danger-soft)', 'border' => 'var(--aui-status-danger-border)', 'text' => 'var(--aui-status-danger-text)', 'icon' => 'fas fa-times-circle'],
        'neutral' => ['bg' => 'var(--aui-status-neutral-soft)', 'border' => 'var(--aui-status-neutral-border)', 'text' => 'var(--aui-status-neutral-text)', 'icon' => 'fas fa-bell'],
    ];
    $colors = $toneMap[$tone] ?? $toneMap['info'];
    $resolvedIcon = $icon ?? $colors['icon'];
@endphp

<div x-data="{ visible: true }"
     x-show="visible"
     x-transition.opacity.duration.150ms
     role="alert"
     {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border px-3.5 py-2.5 text-xs']) }}
     style="background-color: {{ $colors['bg'] }}; border-color: {{ $colors['border'] }}; color: {{ $colors['text'] }};">
    <i class="{{ $resolvedIcon }} mt-0.5 shrink-0 text-sm"></i>
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button"
                @click="visible = false"
                class="shrink-0 rounded p-1 opacity-75 transition hover:opacity-100"
                aria-label="Fermer">
            <i class="fas fa-times text-xs"></i>
        </button>
    @endif
</div>
