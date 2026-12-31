@php
    use Illuminate\Support\Facades\Auth;
    use Modules\Core\Services\ActiveRoleService;
    use Modules\PkgAutorisation\Models\User;

    $topbarUser = Auth::user();
    $topbarRoleService = app(ActiveRoleService::class);
    $topbarActiveRole = ($topbarUser instanceof User) ? $topbarRoleService->getActiveRole($topbarUser) : null;
@endphp

<header class="sticky top-0 flex h-14 shrink-0 items-center justify-between gap-3 border-b px-4 backdrop-blur sm:px-6"
        style="z-index: var(--aui-z-topbar); background-color: var(--aui-topbar-bg); border-color: var(--aui-border);">
    {{-- Partie gauche : Boutons menu + Titre / Fil d'Ariane --}}
    <div class="flex min-w-0 items-center gap-2.5">
        <button type="button"
                @click="$store.activeUi.toggleMobileSidebar()"
                class="aui-sidebar-toggle lg:hidden"
                aria-label="Ouvrir le menu">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <button type="button"
                @click="$store.activeUi.toggleSidebar()"
                class="aui-sidebar-toggle aui-tooltip aui-tooltip-start hidden lg:inline-flex"
                data-aui-sidebar-toggle
                :aria-expanded="(!$store.activeUi.sidebarCollapsed).toString()"
                :aria-label="$store.activeUi.sidebarCollapsed ? 'Déplier le menu (Ctrl+B)' : 'Réduire le menu (Ctrl+B)'"
                :data-aui-tooltip="$store.activeUi.sidebarCollapsed ? 'Déplier le menu (Ctrl+B)' : 'Réduire le menu (Ctrl+B)'">
            {{-- Icône Panel-Left-Close (menu déplié -> réduire) --}}
            <svg class="aui-sidebar-toggle-icon-collapse h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="2.5"></rect>
                <line x1="9" y1="3" x2="9" y2="21"></line>
                <polyline points="15 9 12 12 15 15"></polyline>
            </svg>
            {{-- Icône Panel-Left-Open (menu réduit -> déplier) --}}
            <svg class="aui-sidebar-toggle-icon-expand h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="2.5"></rect>
                <line x1="9" y1="3" x2="9" y2="21"></line>
                <polyline points="13 9 16 12 13 15"></polyline>
            </svg>
        </button>

        <div class="min-w-0">
            @hasSection('topbar_title')
                @yield('topbar_title')
            @elseif (!\Illuminate\Support\Facades\View::hasSection('hide_topbar_title'))
                <h1 class="truncate text-sm font-semibold" style="color: var(--aui-text);">
                    @yield('title', 'Soli LMS')
                </h1>
            @endif
        </div>
    </div>

    {{-- Partie centre (md+) : Raccourcis dynamiques les plus consultés (1 à 5 icônes max) --}}
    @if (!empty($topbarTopMenuItems))
        <nav class="hidden md:inline-flex shrink-0 items-center gap-0.5 rounded-lg border p-0.5"
             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);"
             aria-label="{{ __('Accès rapides les plus consultés') }}"
             data-aui-top-shortcuts>
            @foreach ($topbarTopMenuItems as $shortcut)
                @php
                    $shortcutIcon = (string) ($shortcut['icon'] ?? 'fas fa-circle');
                    $shortcutLabel = (string) ($shortcut['label'] ?? '');
                    $shortcutActive = !empty($shortcut['is_active']);
                    $shortcutInitials = mb_strtoupper(mb_substr(trim($shortcutLabel), 0, 2));
                @endphp
                <a href="{{ $shortcut['url'] }}"
                   class="aui-btn aui-btn-icon-sm aui-tooltip {{ $shortcutActive ? 'aui-btn-soft' : 'aui-btn-ghost' }}"
                   aria-label="{{ $shortcutLabel }}"
                   data-aui-tooltip="{{ $shortcutLabel }}"
                   @if ($shortcutActive) aria-current="page" @endif>
                    @if ($shortcutIcon === 'fas fa-circle')
                        <span class="text-[10px] font-bold leading-none">{{ $shortcutInitials }}</span>
                    @else
                        <i class="{{ $shortcutIcon }}"></i>
                    @endif
                </a>
            @endforeach
        </nav>
    @endif

    {{-- Partie droite : Raccourcis mobile + Rôle actif + Sélecteur 3 Thèmes + Actions --}}
    <div class="flex shrink-0 items-center gap-2">
        {{-- Mobile (< md) : Dropdown compact des raccourcis consultés --}}
        @if (!empty($topbarTopMenuItems))
            <div class="md:hidden" data-aui-top-shortcuts-mobile>
                <x-ui.dropdown align="right" width="w-56">
                    <x-slot:trigger>
                        <button type="button"
                                class="aui-btn aui-btn-ghost aui-btn-icon aui-tooltip"
                                aria-label="{{ __('Accès rapides') }}"
                                data-aui-tooltip="{{ __('Accès rapides') }}">
                            <i class="fas fa-bolt"></i>
                        </button>
                    </x-slot:trigger>

                    <div class="px-3 py-1 text-[10px] font-semibold uppercase tracking-wider"
                         style="color: var(--aui-text-muted);">
                        {{ __('Accès rapides') }}
                    </div>
                    @foreach ($topbarTopMenuItems as $shortcut)
                        @php
                            $shortcutIcon = (string) ($shortcut['icon'] ?? 'fas fa-circle');
                            $shortcutLabel = (string) ($shortcut['label'] ?? '');
                            $shortcutActive = !empty($shortcut['is_active']);
                        @endphp
                        <a href="{{ $shortcut['url'] }}"
                           class="flex items-center gap-2.5 px-3 py-1.5 text-xs transition hover:bg-[var(--aui-surface-subtle)] {{ $shortcutActive ? 'font-semibold' : '' }}"
                           style="color: {{ $shortcutActive ? 'var(--aui-brand-soft-text)' : 'var(--aui-text)' }};">
                            <i class="{{ $shortcutIcon }} w-4 shrink-0 text-center text-xs"></i>
                            <span class="truncate">{{ $shortcutLabel }}</span>
                        </a>
                    @endforeach
                </x-ui.dropdown>
            </div>
        @endif

        {{-- Indicateur rôle isolé --}}
        @if ($topbarActiveRole !== null && app('router')->has('core.active-role.switch'))
            <form action="{{ route('core.active-role.switch') }}" method="POST" class="hidden sm:inline-flex">
                @csrf
                <input type="hidden" name="role" value="">
                <span class="aui-badge aui-badge-amber">
                    <i class="fas fa-user-tag"></i>
                    <span>{{ $topbarRoleService->getRoleLabel($topbarActiveRole) }}</span>
                    <button type="submit" class="ml-1 opacity-75 hover:opacity-100" title="Revenir à tous mes rôles">
                        <i class="fas fa-times text-[10px]"></i>
                    </button>
                </span>
            </form>
        @endif

        {{-- Sélecteur Année de Formation Active --}}
        @if (isset($topbarAnneesFormation) && $topbarAnneesFormation->isNotEmpty() && app('router')->has('core.active-annee-formation.switch'))
            @php
                $activeAnneeLabel = $topbarActiveAnneeFormation?->reference ?: ($topbarActiveAnneeFormation?->titre ?: 'Année');
                $canSwitchAnnee = $topbarCanSwitchAnneeFormation
                    ?? app(\Modules\Core\Services\ActiveAnneeFormationService::class)->canSwitchAnneeFormation();
            @endphp
            @if ($canSwitchAnnee)
                <x-ui.dropdown align="right" width="w-48" data-aui-annee-selector>
                    <x-slot name="trigger">
                        <button type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition-colors"
                                style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);"
                                title="Année de formation active : {{ $activeAnneeLabel }}"
                                aria-label="Changer l'année de formation active ({{ $activeAnneeLabel }})">
                            <i class="fas fa-calendar-alt text-[11px]" style="color: var(--aui-brand);"></i>
                            <span>{{ $activeAnneeLabel }}</span>
                            <i class="fas fa-chevron-down text-[10px]" style="color: var(--aui-text-muted);"></i>
                        </button>
                    </x-slot>

                    <div class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wide"
                         style="color: var(--aui-text-muted);">
                        Année de formation
                    </div>
                    @foreach ($topbarAnneesFormation as $anneeItem)
                        @php
                            $isCurrentAnnee = $topbarActiveAnneeFormation && (int) $topbarActiveAnneeFormation->id === (int) $anneeItem->id;
                            $anneeItemLabel = $anneeItem->reference ?: ($anneeItem->titre ?: ('#' . $anneeItem->id));
                        @endphp
                        <form method="POST" action="{{ route('core.active-annee-formation.switch') }}">
                            @csrf
                            <input type="hidden" name="annee_formation_id" value="{{ $anneeItem->id }}">
                            <button type="submit"
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left text-xs transition-colors"
                                    style="{{ $isCurrentAnnee
                                        ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text); font-weight: 600;'
                                        : 'color: var(--aui-text);' }}">
                                <span>{{ $anneeItemLabel }}</span>
                                @if ($isCurrentAnnee)
                                    <i class="fas fa-check text-[10px]" style="color: var(--aui-brand);"></i>
                                @endif
                            </button>
                        </form>
                    @endforeach
                </x-ui.dropdown>
            @elseif ($topbarActiveAnneeFormation)
                <span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium"
                      style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);"
                      data-aui-annee-readonly
                      title="Année de formation en cours : {{ $activeAnneeLabel }}">
                    <i class="fas fa-calendar-alt text-[11px]" style="color: var(--aui-brand);"></i>
                    <span>{{ $activeAnneeLabel }}</span>
                </span>
            @endif
        @endif

        {{-- Sélecteur 2 Thèmes ActiveUI (Indigo / Sombre) --}}
        <div class="inline-flex items-center gap-0.5 rounded-lg border p-0.5"
             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);"
             role="group"
             aria-label="Choisir le thème">
            <template x-for="item in $store.activeUi.themes" :key="item.id">
                <button type="button"
                        @click="$store.activeUi.setTheme(item.id)"
                        class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs font-medium transition"
                        :style="$store.activeUi.theme === item.id
                            ? {
                                backgroundColor: 'var(--aui-surface)',
                                color: 'var(--aui-text)',
                                borderColor: 'var(--aui-border-strong)',
                                boxShadow: 'var(--aui-shadow-xs)'
                            }
                            : {
                                borderColor: 'transparent',
                                color: 'var(--aui-text-secondary)'
                            }"
                        :title="`Thème ${item.label}`">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full border"
                          :style="{
                              backgroundColor: item.swatch,
                              borderColor: $store.activeUi.theme === 'dark' ? 'rgba(255, 255, 255, 0.45)' : 'rgba(15, 23, 42, 0.22)'
                          }"></span>
                    <span class="hidden md:inline" x-text="item.label"></span>
                </button>
            </template>
        </div>

        {{-- Notifications & Contrôle sonore (ActiveUI) --}}
        @include('layouts.tw._topbar_notifications')

        {{-- Journal des erreurs de la session (affiché uniquement si >= 1 erreur) --}}
        <button type="button"
                x-show="$store.activeUi.errorHistory.length > 0"
                x-cloak
                @click="$store.activeUi.openErrorHistory()"
                data-aui-error-history-trigger
                class="aui-btn aui-btn-danger-soft aui-btn-sm aui-tooltip"
                aria-label="{{ __('Journal des erreurs') }}"
                data-aui-tooltip="{{ __('Journal des erreurs') }}">
            <i class="fas fa-exclamation-circle"></i>
            <span class="hidden sm:inline">{{ __('Erreurs') }}</span>
            <span x-show="$store.activeUi.unreadErrorCount > 0"
                  x-text="$store.activeUi.unreadErrorCount"
                  class="aui-badge aui-badge-danger aui-tabular px-1.5 py-0 text-[10px]"></span>
        </button>

        {{-- Guide utilisateur --}}
        @auth
            @php
                $topbarGuideService = app(\Modules\Core\Services\GuideService::class);
                $topbarAccessibleGuides = $topbarUser instanceof User
                    ? $topbarGuideService->getAccessibleGuides($topbarUser)
                    : [];
                $topbarFirstGuide = is_array($topbarAccessibleGuides) && !empty($topbarAccessibleGuides)
                    ? reset($topbarAccessibleGuides)
                    : null;
                $topbarDefaultGuide = is_array($topbarFirstGuide) ? ($topbarFirstGuide['slug'] ?? null) : null;
            @endphp
            @if (!empty($topbarAccessibleGuides) && app('router')->has('core.guides.index'))
                <button type="button"
                        data-guide-button="navbar"
                        @if ($topbarDefaultGuide) data-guide-slug="{{ $topbarDefaultGuide }}" @endif
                        onclick="if (window.openSoliLmsGuide) { window.openSoliLmsGuide(); } else { window.location.href = @js(route('core.guides.index', array_filter(['route' => request()->route()?->getName()]))); }"
                        class="aui-btn aui-btn-ghost aui-btn-icon"
                        aria-label="{{ __('Aide') }}"
                        title="{{ __('Aide') }}">
                    <i class="far fa-question-circle"></i>
                </button>
            @endif
        @endauth

        {{-- Accès à la page d'accueil publique du site --}}
        @if (app('router')->has('public.home'))
            <a href="{{ route('public.home') }}"
               class="aui-btn aui-btn-ghost aui-btn-sm aui-tooltip"
               aria-label="{{ __('Site public') }}"
               data-aui-tooltip="{{ __('Accueil du site (Partie publique)') }}"
               title="{{ __('Accueil du site (Partie publique)') }}">
                <i class="fas fa-globe"></i>
                <span class="hidden xl:inline">{{ __('Site public') }}</span>
            </a>
        @endif

        {{-- Plein écran --}}
        <button type="button"
                @click="$store.activeUi.toggleFullscreen()"
                class="aui-btn aui-btn-ghost aui-btn-icon hidden sm:inline-flex"
                title="Plein écran">
            <i class="fas fa-expand-arrows-alt"></i>
        </button>

        {{-- Déconnexion --}}
        @auth
            @if (app('router')->has('logout'))
                <form action="{{ route('logout') }}" method="POST" class="inline-flex">
                    @csrf
                    <button type="submit"
                            class="aui-btn aui-btn-ghost aui-btn-icon"
                            title="Se déconnecter">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </form>
            @endif
        @endauth
    </div>
</header>
