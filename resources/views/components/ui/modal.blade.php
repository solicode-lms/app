@props([
    'name',
    'id' => null,
    'title' => null,
    'subtitle' => null,
    'variant' => 'modal', // modal | drawer
    'size' => 'md', // sm | md | lg | xl
    'fullscreenable' => true,
    'flush' => false,
    'compactHeader' => false,
    'bodyClass' => 'p-5',
])

@php
    $sizeClasses = [
        'sm' => 'max-w-md',
        'md' => 'max-w-xl',
        'lg' => 'max-w-3xl',
        'xl' => 'max-w-5xl',
        '2xl' => 'max-w-6xl',
    ];
    $widthClass = $sizeClasses[$size] ?? $sizeClasses['md'];
    $drawerSizes = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-xl',
        'xl' => 'max-w-2xl',
    ];
    $drawerWidth = $drawerSizes[$size] ?? $drawerSizes['md'];
@endphp

<template x-teleport="body">
    <div @if ($id) id="{{ $id }}" @endif
         data-gapp-modal="{{ $name }}"
         data-aui-modal-name="{{ $name }}"
         x-data="auiModal(@js($name), { title: @js($title), subtitle: @js($subtitle) })"
         x-show="isOpen"
         x-cloak
         @keydown.escape.window="onEscape()"
         class="fixed inset-0"
         :class="isOpen ? 'pointer-events-auto' : 'pointer-events-none'"
         :style="{ zIndex: zIndex }"
         role="dialog"
         aria-modal="true"
         aria-labelledby="aui-modal-title-{{ $name }}">

        {{-- Backdrop --}}
        <div x-show="isOpen"
             x-transition.opacity.duration.150ms
             @click="close()"
             class="fixed inset-0 z-0"
             style="background-color: var(--aui-backdrop);"></div>

        @if ($variant === 'drawer')
            <div class="pointer-events-none fixed inset-y-0 right-0 z-10 flex max-w-full pl-10">
                <div x-show="isOpen"
                     x-transition:enter="transform transition ease-out duration-200"
                     x-transition:enter-start="translate-x-full"
                     x-transition:enter-end="translate-x-0"
                     x-transition:leave="transform transition ease-in duration-150"
                     x-transition:leave-start="translate-x-0"
                     x-transition:leave-end="translate-x-full"
                     class="pointer-events-auto relative flex h-full w-screen flex-col border-l {{ $drawerWidth }}"
                     style="background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                    <div class="flex items-center justify-between gap-3 border-b px-5 py-3.5" style="border-color: var(--aui-border);">
                        <div class="min-w-0">
                            <h3 id="aui-modal-title-{{ $name }}"
                                class="truncate text-sm font-semibold"
                                style="color: var(--aui-text);"
                                x-text="resolvedTitle">{{ $title }}</h3>
                            <p x-show="resolvedSubtitle"
                               x-text="resolvedSubtitle"
                               class="truncate text-xs"
                               style="color: var(--aui-text-muted);">{{ $subtitle }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @isset($headerActions)
                                {{ $headerActions }}
                            @endisset
                            <button type="button" @click="close()" class="aui-btn aui-btn-ghost aui-btn-icon-sm" aria-label="Fermer">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    <div x-show="isLoading" x-cloak class="aui-modal-loading-pill" aria-live="polite">
                        <span class="aui-spinner"></span>
                        <span>Requête en cours...</span>
                    </div>

                    @if ($flush)
                        <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
                            {{ $slot }}
                        </div>
                    @else
                        <div data-aui-modal-body class="flex-1 overflow-y-auto {{ $bodyClass }}">
                            {{ $slot }}
                        </div>
                    @endif

                    @isset($footer)
                        <div class="flex items-center justify-end gap-2 border-t px-5 py-3"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                            {{ $footer }}
                        </div>
                    @endisset
                </div>
            </div>
        @else
            <div @click.self="close()" class="fixed inset-0 z-10 flex items-center justify-center p-4">
                <div x-show="isOpen"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-120"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative flex w-full flex-col overflow-hidden border transition-all duration-150"
                     :class="fullscreen ? 'h-[95vh] max-w-[96vw] rounded-lg' : 'max-h-[90vh] {{ $widthClass }} rounded-xl'"
                     style="background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                    <div class="flex items-center justify-between gap-3 border-b {{ $compactHeader ? 'px-4 py-2.5' : 'px-5 py-3.5' }}" style="border-color: var(--aui-border);">
                        <div class="min-w-0">
                            <h3 id="aui-modal-title-{{ $name }}"
                                class="truncate text-sm font-semibold"
                                style="color: var(--aui-text);"
                                x-text="resolvedTitle">{{ $title }}</h3>
                            <p x-show="resolvedSubtitle"
                               x-text="resolvedSubtitle"
                               class="truncate text-xs"
                               style="color: var(--aui-text-muted);">{{ $subtitle }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @isset($headerActions)
                                {{ $headerActions }}
                            @endisset
                            @if ($fullscreenable)
                                <button type="button"
                                        @click="fullscreen = !fullscreen"
                                        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                        :title="fullscreen ? 'Réduire' : 'Plein écran'">
                                    <i class="fas" :class="fullscreen ? 'fa-compress-alt' : 'fa-expand-alt'"></i>
                                </button>
                            @endif
                            <button type="button" @click="close()" class="aui-btn aui-btn-ghost aui-btn-icon-sm" aria-label="Fermer">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    <div x-show="isLoading" x-cloak class="aui-modal-loading-pill" aria-live="polite">
                        <span class="aui-spinner"></span>
                        <span>Requête en cours...</span>
                    </div>

                    @if ($flush)
                        <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
                            {{ $slot }}
                        </div>
                    @else
                        <div data-aui-modal-body class="flex-1 overflow-y-auto {{ $bodyClass }}">
                            {{ $slot }}
                        </div>
                    @endif

                    @isset($footer)
                        <div class="flex items-center justify-end gap-2 border-t px-5 py-3"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                            {{ $footer }}
                        </div>
                    @endisset
                </div>
            </div>
        @endif
    </div>
</template>
