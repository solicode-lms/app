<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="vscode-dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>VS Directives — PkgGapp</title>

    {{-- Anti-flash : applique le thème sauvegardé (défaut vscode-dark dans VS Directives) --}}
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('activeui-theme');
                if (saved === 'indigo' || saved === 'teal' || saved === 'dark' || saved === 'vscode-dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                } else {
                    document.documentElement.setAttribute('data-theme', 'vscode-dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/admin-tw.css', 'resources/js/admin-tw.js'])
    <style>
        html, body { height: 100vh; width: 100vw; overflow: hidden; margin: 0; }
        .vsd-activity-bar { background-color: var(--aui-surface-subtle); border-color: var(--aui-border); }
        .vsd-statusbar { background-color: var(--aui-brand); color: var(--aui-brand-fg); }
        [data-theme="vscode-dark"] .vsd-statusbar { background-color: #181818; color: #b8b8b8; border-top: 1px solid var(--aui-border); }
        .vsd-splitter-v { width: 4px; flex: 0 0 4px; cursor: col-resize; transition: background-color 0.12s; }
        .vsd-splitter-v:hover { background-color: var(--aui-brand); }
        .vsd-splitter-h { height: 4px; flex: 0 0 4px; cursor: row-resize; background-color: var(--aui-border); transition: background-color 0.12s; }
        .vsd-splitter-h:hover { background-color: var(--aui-brand); }
        .vsd-terminal { background-color: #181818; color: #d4d4d4; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    </style>
</head>
<body class="antialiased" style="background-color: var(--aui-bg); color: var(--aui-text);">
    {{-- Sprites SVG locaux partagés (`PkgGapp::svg.*`, indépendant de Studio V1) --}}
    <div class="hidden" aria-hidden="true">
        @include('PkgGapp::svg._group_svg')
        @include('PkgGapp::svg._meta_svg')
    </div>

    <div class="flex h-screen w-screen flex-col overflow-hidden text-xs"
         x-data='vsDirectivesWorkbench(@json($bootConfig))'
         @keydown.window="handleKeydown($event)"
         x-cloak>

        {{-- ZONE 0 : BARRE SUPÉRIEURE DE COMMANDE (38px) --}}
        <header class="flex h-[38px] shrink-0 items-center justify-between gap-2 border-b px-2.5 select-none"
                style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
            <div class="flex items-center gap-2">
                <a href="{{ route('gappEntities.index') }}"
                   class="aui-btn aui-btn-ghost aui-btn-xs"
                   title="{{ __('Retour vers Active LMS') }}">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <span class="inline-flex h-5 w-5 items-center justify-center rounded text-[10px] font-bold"
                      style="background-color: var(--aui-brand); color: var(--aui-brand-fg);">VD</span>
                <strong class="text-xs font-semibold">VS Directives</strong>
                <span class="aui-badge aui-badge-brand text-[10px]">gapp · root</span>
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="openSpecialTab('project', null, 'Projet Global')">
                    <i class="fas fa-globe"></i><span>Projet</span>
                </button>
            </div>

            <button type="button"
                    class="hidden max-w-md flex-1 items-center justify-center gap-2 rounded border px-3 py-1 text-xs md:flex"
                    style="background-color: var(--aui-bg); border-color: var(--aui-border-strong); color: var(--aui-text-muted);"
                    @click="quickOpenVisible = true; quickOpenQuery = ''">
                <i class="fas fa-search text-[11px]"></i>
                <span>{{ __('Rechercher une entité ou une directive...') }}</span>
                <kbd class="aui-kbd">Ctrl+P</kbd>
            </button>

            <div class="flex items-center gap-1.5">
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" :disabled="cliRunning" @click="runCli('sync')">
                    <i class="fas fa-sync-alt"></i><span class="hidden sm:inline">Sync</span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-primary aui-btn-xs"
                        :disabled="cliRunning || !activeEntityId"
                        @click="runCli('make:crud')">
                    <i class="fas fa-bolt"></i>
                    <span x-text="currentEntity ? ('Générer ' + currentEntity.name) : 'Générer'"></span>
                </button>

                <span class="mx-0.5 h-4 w-px" style="background-color: var(--aui-border);"></span>

                <button type="button" class="aui-btn aui-btn-icon-sm" :class="leftVisible ? 'aui-btn-soft' : 'aui-btn-ghost'" @click="leftVisible = !leftVisible" title="Volet gauche (Ctrl+B)"><i class="fas fa-columns"></i></button>
                <button type="button" class="aui-btn aui-btn-icon-sm" :class="bottomVisible ? 'aui-btn-soft' : 'aui-btn-ghost'" @click="bottomVisible = !bottomVisible" title="Console basse (Ctrl+J)"><i class="fas fa-terminal"></i></button>
                <button type="button" class="aui-btn aui-btn-icon-sm" :class="rightVisible ? 'aui-btn-soft' : 'aui-btn-ghost'" @click="rightVisible = !rightVisible" title="Panneau IA droit (Ctrl+Alt+B)"><i class="fas fa-robot"></i></button>
                <button type="button"
                        class="aui-btn aui-btn-icon-sm"
                        :class="isFullscreen ? 'aui-btn-soft' : 'aui-btn-ghost'"
                        @click="toggleFullscreen()"
                        :title="isFullscreen ? '{{ __('Quitter le plein écran') }}' : '{{ __('Plein écran') }}'"
                        :aria-label="isFullscreen ? '{{ __('Quitter le plein écran') }}' : '{{ __('Plein écran') }}'">
                    <i class="fas" :class="isFullscreen ? 'fa-compress-arrows-alt' : 'fa-expand-arrows-alt'"></i>
                </button>

                <select class="aui-select aui-select-sm w-28"
                        :value="$store.activeUi.theme"
                        @change="$store.activeUi.setTheme($event.target.value)"
                        title="{{ __('Thème global ActiveUI') }}">
                    <template x-for="th in $store.activeUi.themes" :key="th.id">
                        <option :value="th.id" :selected="$store.activeUi.theme === th.id" x-text="th.label"></option>
                    </template>
                </select>
            </div>
        </header>

        {{-- CORPS PRINCIPAL 3 VOLETS --}}
        <div class="flex min-h-0 flex-1 overflow-hidden">
            @include('PkgGapp::vsDirectives._left_sidebar')

            <div class="vsd-splitter-v" x-show="leftVisible" @mousedown="startResize('left', $event)"></div>

            {{-- COLONNE CENTRALE (ÉDITEUR + CONSOLE BASSE) --}}
            <main class="flex min-h-0 min-w-[320px] flex-1 flex-col overflow-hidden">
                @include('PkgGapp::vsDirectives._center_workbench')

                <div class="vsd-splitter-h" x-show="bottomVisible" @mousedown="startResize('bottom', $event)"></div>

                @include('PkgGapp::vsDirectives._bottom_console')
            </main>

            <div class="vsd-splitter-v" x-show="rightVisible" @mousedown="startResize('right', $event)"></div>

            @include('PkgGapp::vsDirectives._right_ai_guide')
        </div>

        {{-- ZONE 5 : STATUS BAR (24px) --}}
        <footer class="vsd-statusbar flex h-6 shrink-0 items-center justify-between px-2.5 text-[11px] select-none">
            <div class="flex items-center gap-3">
                <span class="font-mono font-semibold" x-text="'gapp · env=' + appEnv + ' · CLI actif'"></span>
                <span x-show="currentEntity" x-text="'Couche CRUD · driver: ' + (currentEntity?.storage_driver || 'sql')"></span>
                <button type="button" class="rounded px-1.5 hover:bg-white/20" @click="bottomVisible = true; bottomTab = 'problems'">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <span x-text="'Problèmes : ' + problemsList.length"></span>
                </button>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" class="rounded px-1.5 hover:bg-white/20" @click="rightVisible = true; rightTab = 'ai'"
                        x-text="'Fiches IA : ' + aiWaitingCount + ' attente · ' + aiAnsweredCount + ' réponse(s)'"></button>
                <button type="button" class="rounded px-1.5 hover:bg-white/20" @click="leftVisible = true; leftView = 'changes'"
                        x-text="'Non générées : ' + (pendingChanges.total_changes || 0)"></button>
                <span x-text="'Thème : ' + $store.activeUi.theme"></span>
            </div>
        </footer>

        {{-- QUICK OPEN CTRL+P --}}
        <div x-show="quickOpenVisible" x-cloak class="fixed inset-0 z-50 flex items-start justify-center bg-black/50 pt-16" @click.self="quickOpenVisible = false">
            <div class="w-full max-w-xl overflow-hidden rounded-lg border shadow-xl" style="background-color: var(--aui-surface); border-color: var(--aui-border-strong);">
                <div class="border-b p-2.5" style="border-color: var(--aui-border);">
                    <input type="text" class="aui-input aui-input-sm" x-model="quickOpenQuery" placeholder="Tapez le nom d'une entité ou d'une directive..." autofocus>
                </div>
                <div class="max-h-80 divide-y overflow-y-auto" style="border-color: var(--aui-border);">
                    <template x-for="(item, idx) in quickOpenItems" :key="'qo-' + idx">
                        <button type="button" class="flex w-full items-center justify-between px-3 py-2 text-left hover:bg-[var(--aui-brand-soft)]"
                                @click="item.run(); quickOpenVisible = false">
                            <div>
                                <strong x-text="item.label"></strong>
                                <span class="ml-2 text-[11px]" style="color: var(--aui-text-muted);" x-text="item.sub"></span>
                            </div>
                            <span class="aui-badge aui-badge-neutral text-[10px]" x-text="item.kind"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.tw._toasts')
</body>
</html>
