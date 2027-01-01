<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="indigo">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Soli LMS') — Soli LMS · Active LMS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    {{-- Anti-flash : applique immédiatement le thème, l'état du menu et le masquage pré-hydratation Alpine avant le premier rendu --}}
    <style>
        [x-cloak] { display: none !important; }
        html[data-aui-booting="1"] .aui-main-shell main { opacity: 0; }
        .aui-main-shell main { transition: opacity 90ms ease-out; }
    </style>
    <script>
        (function () {
            try {
                document.documentElement.setAttribute('data-aui-booting', '1');
                var saved = localStorage.getItem('activeui-theme');
                if (saved === 'vscode-dark') saved = 'dark';
                if (saved === 'indigo' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
                if (localStorage.getItem('activeui-sidebar-collapsed') === '1') {
                    document.documentElement.setAttribute('data-sidebar-collapsed', '1');
                }
                window.setTimeout(function () {
                    document.documentElement.removeAttribute('data-aui-booting');
                }, 900);
            } catch (e) {}
        })();
    </script>

    {{-- Contexte UI partagé pour gapp-ui (Alpine.store('context')) --}}
    @php
        $resolvedUiContext = array_merge($uiContext ?? [], array_filter([
            'refreshInterval' => $refreshInterval ?? null,
            'initialVersion' => $initialVersion ?? null,
            'initialFilters' => $initialFilterValues ?? null,
            'initialFilterLabels' => $initialFilterLabels ?? null,
            'initialSearch' => $initialSearch ?? null,
            'isFilterPinned' => $isFilterPinned ?? null,
            'widgetViewConfig' => $widgetViewConfig ?? null,
            'pinFilterUrl' => app('router')->has('userModelFilters.pin') ? route('userModelFilters.pin') : null,
            'unpinFilterUrl' => app('router')->has('userModelFilters.unpin') ? route('userModelFilters.unpin') : null,
        ], static fn ($value) => $value !== null));
    @endphp
    <script id="gapp-ui-context" type="application/json">@json($resolvedUiContext)</script>

    @vite(['resources/css/admin-tw.css', 'resources/js/admin-tw.js'])
    @stack('styles')
</head>

<body x-data class="min-h-screen antialiased">
    @php
        $isEmbedded = request()->boolean('embedded');
    @endphp
    <div class="flex min-h-screen" style="background-color: var(--aui-bg); color: var(--aui-text);">
        @unless($isEmbedded)
            {{-- Backdrop mobile sidebar --}}
            <div x-show="$store.activeUi.mobileSidebarOpen"
                 x-cloak
                 x-transition.opacity.duration.150ms
                 @click="$store.activeUi.mobileSidebarOpen = false"
                 class="fixed inset-0 lg:hidden"
                 style="z-index: calc(var(--aui-z-sidebar) - 1); background-color: var(--aui-backdrop);"></div>

            {{-- Sidebar ActiveUI --}}
            @include('layouts.tw._sidebar')
        @endunless

        {{-- Colonne principale --}}
        <div class="flex min-w-0 flex-1 flex-col {{ $isEmbedded ? '' : 'aui-main-shell' }}">
            @unless($isEmbedded)
                {{-- Topbar ActiveUI --}}
                @include('layouts.tw._topbar')

                {{-- Bandeau assistance Root (impersonation) --}}
                @if (session()->has('impersonated_by_id'))
                    <div class="border-b px-4 py-2 text-xs sm:px-6"
                         style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-user-secret"></i>
                                <strong>{{ __('Mode assistance Root actif') }}</strong>
                                <span>— {{ __('Connecté en tant que :name (par :actor).', [
                                    'name' => auth()->user()?->name ?? '',
                                    'actor' => session('impersonated_by_name', 'Root'),
                                ]) }}</span>
                            </div>
                            <span class="aui-badge aui-badge-amber">{{ __('Session temporaire') }}</span>
                        </div>
                    </div>
                @endif
            @endunless

            {{-- Zone de contenu principal --}}
            <main class="{{ $isEmbedded ? 'flex-1 p-3 sm:p-4' : 'flex-1 ' . trim($__env->yieldContent('main_class', 'px-4 py-5 sm:px-6')) }}">
                @yield('content')
            </main>

            @unless($isEmbedded)
                {{-- Footer discret Soli LMS (Instance Active LMS) --}}
                <footer class="border-t px-4 py-3 text-xs sm:px-6"
                        style="border-color: var(--aui-border); color: var(--aui-text-muted); background-color: var(--aui-surface);">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span>
                            <strong style="color: var(--aui-text-secondary);">Soli LMS</strong>
                            <span>· Instance Active LMS</span>
                        </span>
                        <span>Version 0.1.0</span>
                    </div>
                </footer>
            @endunless
        </div>
    </div>

    {{-- Conteneur de Toasts non bloquants --}}
    @include('layouts.tw._toasts')

    {{-- Journal consultable des erreurs de session --}}
    @include('layouts.tw._error_history_drawer')

    {{-- Modale Guide utilisateur ActiveUI --}}
    @include('layouts.tw._guide_modal')

    @unless($isEmbedded)
        {{-- Modale Suivi des accompagnements (W-06) --}}
        @includeIf('PkgWidgets::widget.types._suivi_accompagnements_modal')
    @endunless

    {{-- Modales globales PkgAbsences (pointage apprenant & lancement séance formateur) --}}
    @includeIf('PkgAbsences::presence.custom._startup_modal')
    @includeIf('PkgAbsences::seancePlanning.custom._confirm_modal')

    <script>
        window.notifications = window.notifications || [];
        @if (session('info'))
            window.notifications.push({ type: 'info', message: @json(session('info')) });
        @endif
        @if (session('success'))
            window.notifications.push({ type: 'success', message: @json(session('success')) });
        @endif
        @if (session('warning'))
            window.notifications.push({ type: 'warning', message: @json(session('warning')) });
        @endif
        @if (session('error'))
            window.notifications.push({ type: 'danger', message: @json(session('error')) });
        @endif
    </script>

    @stack('scripts')
</body>

</html>
