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
                class="aui-btn aui-btn-ghost aui-btn-icon lg:hidden"
                aria-label="Ouvrir le menu">
            <i class="fas fa-bars"></i>
        </button>

        <button type="button"
                @click="$store.activeUi.toggleSidebar()"
                class="aui-btn aui-btn-ghost aui-btn-icon hidden lg:inline-flex"
                :title="$store.activeUi.sidebarCollapsed ? 'Déplier le menu' : 'Réduire le menu'">
            <i class="fas" :class="$store.activeUi.sidebarCollapsed ? 'fa-indent' : 'fa-outdent'"></i>
        </button>

        <div class="min-w-0">
            @hasSection('topbar_title')
                @yield('topbar_title')
            @else
                <h1 class="truncate text-sm font-semibold" style="color: var(--aui-text);">
                    @yield('title', 'Active LMS')
                </h1>
            @endif
        </div>
    </div>

    {{-- Partie droite : Rôle actif + Sélecteur 3 Thèmes + Actions --}}
    <div class="flex shrink-0 items-center gap-2">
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

        {{-- Sélecteur 3 Thèmes ActiveUI (Indigo / Teal / Sombre) --}}
        <div class="inline-flex items-center rounded-lg border p-0.5"
             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);"
             role="group"
             aria-label="Choisir le thème">
            <template x-for="item in $store.activeUi.themes" :key="item.id">
                <button type="button"
                        @click="$store.activeUi.setTheme(item.id)"
                        class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium transition"
                        :style="$store.activeUi.theme === item.id
                            ? 'background-color: var(--aui-surface); color: var(--aui-text); box-shadow: var(--aui-shadow-xs);'
                            : 'color: var(--aui-text-muted);'"
                        :title="`Thème ${item.label}`">
                    <span class="h-2.5 w-2.5 rounded-full border border-black/15"
                          :style="`background-color: ${item.swatch}`"></span>
                    <span class="hidden md:inline" x-text="item.label"></span>
                </button>
            </template>
        </div>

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
                        onclick="if (window.openSoliLmsGuide) { window.openSoliLmsGuide(); } else { window.location.href = @js(route('core.guides.index')); }"
                        class="aui-btn aui-btn-ghost aui-btn-icon"
                        aria-label="{{ __('Aide') }}"
                        title="{{ __('Aide') }}">
                    <i class="far fa-question-circle"></i>
                </button>
            @endif
        @endauth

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
