@php
    use Illuminate\Support\Facades\Auth;
    use Modules\Core\Services\ActiveRoleService;
    use Modules\Core\Services\MenuItemService;
    use Modules\PkgAutorisation\Models\User;

    $twUser = Auth::user();
    $twActiveRoleService = app(ActiveRoleService::class);
    $twSidebarSections = ($twUser instanceof User)
        ? $twActiveRoleService->withUiScope(static fn () => app(MenuItemService::class)->getSidebarTreeForUser($twUser))
        : [];
    $twAvailableRoles = ($twUser instanceof User) ? $twActiveRoleService->getAvailableRoles($twUser) : collect();
    $twIsMultiRole = $twAvailableRoles->count() >= 2;
    $twActiveRole = $twIsMultiRole ? $twActiveRoleService->getActiveRole($twUser) : null;
    $twAnneeFormation = $uiContext['annee_formation'] ?? session('user_annee_formation', '');
    $twApprenantGroupeLabel = null;
    if ($twUser instanceof User) {
        try {
            $twApprenantGroupeLabel = app(\Modules\PkgWidgets\Services\GroupeDashboardConfigService::class)
                ->resolveApprenantGroupeLabel($twUser);
        } catch (\Throwable) {
            $twApprenantGroupeLabel = null;
        }
    }
@endphp

<aside class="fixed inset-y-0 left-0 flex flex-col border-r transition-all duration-200"
       :class="[
           $store.activeUi.mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
           $store.activeUi.sidebarCollapsed ? 'w-64 lg:w-[4.5rem]' : 'w-64'
       ]"
       style="z-index: var(--aui-z-sidebar); background-color: var(--aui-sidebar-bg); border-color: var(--aui-sidebar-border);">

    {{-- Marque Soli LMS (Instance Active LMS) --}}
    <div class="flex h-14 shrink-0 items-center justify-between border-b px-3.5" style="border-color: var(--aui-sidebar-border);">
        <a href="{{ Auth::check() && app('router')->has('dashboard.index') ? route('dashboard.index') : (Auth::check() && app('router')->has('dashbaord') ? route('dashbaord') : url('/dev/design-system')) }}"
           class="flex min-w-0 items-center gap-2.5">
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white p-1 shadow-xs ring-1 ring-black/5">
                <img src="{{ asset('images/logo.png') }}"
                     alt="Soli LMS"
                     class="h-full w-full object-contain">
            </span>
            <div class="min-w-0 truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">
                <p class="truncate text-sm font-bold tracking-tight" style="color: var(--aui-text);">Soli LMS</p>
                @if ($twAnneeFormation)
                    <p class="truncate text-[11px]" style="color: var(--aui-sidebar-muted);">Active LMS · {{ $twAnneeFormation }}</p>
                @else
                    <p class="truncate text-[11px]" style="color: var(--aui-sidebar-muted);">Propulsé par Active LMS</p>
                @endif
            </div>
        </a>

        <button type="button"
                @click="$store.activeUi.mobileSidebarOpen = false"
                class="aui-btn aui-btn-ghost aui-btn-icon-sm lg:hidden"
                aria-label="Fermer le menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    {{-- Carte Utilisateur & Sélecteur de rôles --}}
    @if ($twUser)
        <div class="border-b px-3 py-3" style="border-color: var(--aui-sidebar-border);"
             x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                      style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);">
                    {{ mb_strtoupper(mb_substr($twUser->name ?? 'U', 0, 2)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold" style="color: var(--aui-text);">{{ $twUser->name }}</p>
                    <p class="truncate text-[11px]" style="color: var(--aui-sidebar-muted);">{{ $twUser->email }}</p>
                    @if ($twApprenantGroupeLabel)
                        <p class="mt-1 inline-flex max-w-full items-center gap-1 truncate rounded-md px-1.5 py-0.5 text-[10px] font-medium"
                           data-sidebar-apprenant-groupe="1"
                           style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);"
                           title="{{ __('Groupe : :groupe', ['groupe' => $twApprenantGroupeLabel]) }}">
                            <i class="fas fa-users shrink-0 text-[9px]"></i>
                            <span class="truncate">{{ $twApprenantGroupeLabel }}</span>
                        </p>
                    @endif
                </div>
            </div>

            @if ($twIsMultiRole && app('router')->has('core.active-role.switch'))
                <form action="{{ route('core.active-role.switch') }}" method="POST" class="mt-2.5 flex flex-wrap gap-1">
                    @csrf
                    <button type="submit"
                            name="role"
                            value=""
                            class="aui-btn aui-btn-xs {{ $twActiveRole === null ? 'aui-btn-soft font-semibold' : 'aui-btn-ghost' }}">
                        Tous
                    </button>
                    @foreach ($twAvailableRoles as $role)
                        <button type="submit"
                                name="role"
                                value="{{ $role->name }}"
                                class="aui-btn aui-btn-xs {{ $twActiveRole === $role->name ? 'aui-btn-primary' : 'aui-btn-ghost' }}">
                            {{ $twActiveRoleService->getRoleLabel($role->name) }}
                        </button>
                    @endforeach
                </form>
            @endif
        </div>
    @endif

    {{-- Arbre de navigation --}}
    <nav class="flex-1 overflow-y-auto px-2.5 py-3" aria-label="Navigation principale">
        @if (!empty($twSidebarSections))
            <div class="space-y-4">
                @foreach ($twSidebarSections as $section)
                    <div>
                        @if ($section['show_header'])
                            <p class="mb-1.5 px-2.5 text-[10px] font-semibold uppercase tracking-wider"
                               style="color: var(--aui-sidebar-muted);"
                               x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">
                                {{ $section['role_label'] }}
                            </p>
                        @endif

                        <ul class="space-y-0.5">
                            @foreach ($section['items'] as $item)
                                @if (!empty($item['children']))
                                    <li x-data="{ open: @js((bool) ($item['is_open'] ?? false)) }">
                                        <button type="button"
                                                @click="open = !open"
                                                class="aui-nav-link w-full justify-between {{ !empty($item['is_open']) ? 'aui-nav-link-active' : '' }}"
                                                title="{{ $item['label'] }}">
                                            <span class="flex min-w-0 items-center gap-2.5">
                                                <i class="{{ $item['icon'] }} w-4 shrink-0 text-center text-xs"></i>
                                                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">{{ $item['label'] }}</span>
                                            </span>
                                            <i class="fas fa-chevron-right text-[10px] transition-transform duration-150"
                                               :class="open ? 'rotate-90' : ''"
                                               x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen"></i>
                                        </button>

                                        <ul x-show="open && (!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen)"
                                            x-cloak
                                            class="mt-0.5 space-y-0.5 pl-6">
                                            @foreach ($item['children'] as $child)
                                                <li>
                                                    <a href="{{ $child['url'] }}"
                                                       class="aui-nav-link py-1.5 text-xs {{ !empty($child['is_active']) ? 'aui-nav-link-active' : '' }}">
                                                        <i class="{{ $child['icon'] }} w-3.5 shrink-0 text-center text-[11px]"></i>
                                                        <span class="truncate">{{ $child['label'] }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @else
                                    <li>
                                        <a href="{{ $item['url'] }}"
                                           class="aui-nav-link {{ !empty($item['is_active']) ? 'aui-nav-link-active' : '' }}"
                                           title="{{ $item['label'] }}">
                                            <i class="{{ $item['icon'] }} w-4 shrink-0 text-center text-xs"></i>
                                            <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @elseif (request()->routeIs('core.design-system.showcase'))
            {{-- Navigation de prévisualisation (uniquement sur la page Vitrine /dev/design-system) --}}
            <div class="space-y-4">
                <div>
                    <p class="mb-1.5 px-2.5 text-[10px] font-semibold uppercase tracking-wider"
                       style="color: var(--aui-sidebar-muted);"
                       x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">
                        Catalogue ActiveUI
                    </p>
                    <ul class="space-y-0.5">
                        <li>
                            <a href="#section-tokens" class="aui-nav-link aui-nav-link-active" title="Tokens & Palette">
                                <i class="fas fa-swatchbook w-4 shrink-0 text-center text-xs"></i>
                                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">Tokens & Palette</span>
                            </a>
                        </li>
                        <li>
                            <a href="#section-kpi" class="aui-nav-link" title="Cartes KPI">
                                <i class="fas fa-chart-line w-4 shrink-0 text-center text-xs"></i>
                                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">Cartes KPI (T-053)</span>
                            </a>
                        </li>
                        <li>
                            <a href="#section-actions" class="aui-nav-link" title="Boutons & Badges">
                                <i class="fas fa-shapes w-4 shrink-0 text-center text-xs"></i>
                                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">Boutons, Badges & Alertes</span>
                            </a>
                        </li>
                        <li>
                            <a href="#section-forms" class="aui-nav-link" title="Formulaires">
                                <i class="fas fa-edit w-4 shrink-0 text-center text-xs"></i>
                                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">Formulaires</span>
                            </a>
                        </li>
                        <li>
                            <a href="#section-table" class="aui-nav-link" title="Tableaux CRUD">
                                <i class="fas fa-table w-4 shrink-0 text-center text-xs"></i>
                                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">Tableaux CRUD</span>
                            </a>
                        </li>
                        <li>
                            <a href="#section-interactive" class="aui-nav-link" title="Overlays & Alpine">
                                <i class="fas fa-layer-group w-4 shrink-0 text-center text-xs"></i>
                                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">Modales, Drawer & Tabs</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        @else
            {{-- Repli dynamique pour tout rôle connecté sans entrées dans menu_items --}}
            @php
                $twDiscoveredByModule = \Modules\Core\Menus\MenuRegistry::discoverModuleIndexEntries();
                $twOrderedModules = \Modules\Core\Menus\MenuRegistry::orderDiscoveredModules($twDiscoveredByModule);
            @endphp
            <ul class="space-y-0.5">
                @if (app('router')->has('dashboard.index') || app('router')->has('dashbaord'))
                    <li>
                        <a href="{{ app('router')->has('dashboard.index') ? route('dashboard.index') : route('dashbaord') }}"
                           class="aui-nav-link {{ request()->is('admin') || request()->is('admin/tableau-de-bord*') ? 'aui-nav-link-active' : '' }}"
                           title="{{ __('Core::dashboard.title') }}">
                            <i class="fas fa-home w-4 shrink-0 text-center text-xs"></i>
                            <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">{{ __('Core::dashboard.title') }}</span>
                        </a>
                    </li>
                @endif
                @if ($twUser && app('router')->has('vsDirectives.index') && $twUser->hasAnyRole(['root', \Modules\PkgAutorisation\Models\Role::GAPP_ROLE]))
                    <li>
                        <a href="{{ route('vsDirectives.index') }}"
                           class="aui-nav-link {{ request()->is('admin/PkgGapp/vs-directives*') ? 'aui-nav-link-active' : '' }}"
                           title="VS Directives">
                            <i class="fas fa-code w-4 shrink-0 text-center text-xs"></i>
                            <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">VS Directives</span>
                        </a>
                    </li>
                @endif
                @foreach ($twOrderedModules as $twModSlug => $twModInfo)
                    @if ($twModSlug === 'PkgBlog')
                        @continue
                    @endif
                    @php
                        $twModRoutes = $twDiscoveredByModule[$twModSlug] ?? [];
                        $twVisibleRoutes = array_values(array_filter($twModRoutes, static fn ($r) => $twUser && $twUser->can($r['permission_name']) && app('router')->has($r['route_name'])));
                    @endphp
                    @if (!empty($twVisibleRoutes))
                        <li x-data="{ open: @js(request()->is('admin/' . $twModSlug . '*')) }">
                            <button type="button"
                                    @click="open = !open"
                                    class="aui-nav-link w-full justify-between {{ request()->is('admin/' . $twModSlug . '*') ? 'aui-nav-link-active' : '' }}"
                                    title="{{ $twModInfo['label'] }}">
                                <span class="flex min-w-0 items-center gap-2.5">
                                    <i class="{{ $twModInfo['icon'] }} w-4 shrink-0 text-center text-xs"></i>
                                    <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">{{ $twModInfo['label'] }}</span>
                                </span>
                                <i class="fas fa-chevron-right text-[10px] transition-transform duration-150"
                                   :class="open ? 'rotate-90' : ''"
                                   x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen"></i>
                            </button>
                            <ul x-show="open && (!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen)" x-cloak class="mt-0.5 space-y-0.5 pl-6">
                                @foreach ($twVisibleRoutes as $twRoute)
                                    <li>
                                        <a href="{{ route($twRoute['route_name']) }}"
                                           class="aui-nav-link py-1.5 text-xs {{ request()->is($twRoute['url_pattern']) ? 'aui-nav-link-active' : '' }}">
                                            <i class="{{ $twRoute['icon'] }} w-3.5 shrink-0 text-center text-[11px]"></i>
                                            <span class="truncate">{{ $twRoute['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
    </nav>

    {{-- Pied de sidebar : lien Vitrine en environnement dev --}}
    @if (app()->environment(['local', 'developpement', 'development', 'testing']) && app('router')->has('core.design-system.showcase'))
        <div class="border-t p-2.5" style="border-color: var(--aui-sidebar-border);">
            <a href="{{ route('core.design-system.showcase') }}"
               class="aui-nav-link {{ request()->routeIs('core.design-system.showcase') ? 'aui-nav-link-active' : '' }}"
               title="Vitrine ActiveUI">
                <i class="fas fa-palette w-4 shrink-0 text-center text-xs"></i>
                <span class="truncate" x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen">Vitrine ActiveUI</span>
            </a>
        </div>
    @endif
</aside>
