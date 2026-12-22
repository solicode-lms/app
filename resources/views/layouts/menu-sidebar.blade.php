@php
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\File;
    use Modules\Core\Services\MenuItemService;
    use Modules\PkgAutorisation\Models\User;

    $sidebarSections = (Auth::check() && Auth::user() instanceof User)
        ? app(MenuItemService::class)->getSidebarTreeForUser(Auth::user())
        : [];

    $dynamicMenus = [];
    if (empty($sidebarSections)) {
        $modules = DB::table('sys_modules')
            ->orderBy('ordre', 'asc')
            ->pluck('slug');

        foreach ($modules as $moduleName) {
            $menuPath = base_path("modules/$moduleName/resources/views/layouts/_sidebar.blade.php");

            if (File::exists($menuPath)) {
                $dynamicMenus[] = $moduleName . '::layouts._sidebar';
            }
        }
    }
@endphp

@if (!empty($sidebarSections))
    @foreach ($sidebarSections as $section)
        @if ($section['show_header'])
            <li class="nav-header text-uppercase text-info font-weight-bold pt-2">
                {{ $section['role_label'] }}
            </li>
        @endif

        @foreach ($section['items'] as $item)
            @if (!empty($item['children']))
                <li class="nav-item has-treeview {{ $item['is_open'] ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $item['is_open'] ? 'active' : '' }}">
                        <i class="nav-icon {{ $item['icon'] }}"></i>
                        <p>
                            {{ $item['label'] }}
                            <i class="fas fa-angle-left right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        @foreach ($item['children'] as $child)
                            <li class="nav-item">
                                <a href="{{ $child['url'] }}" class="nav-link {{ $child['is_active'] ? 'active' : '' }}">
                                    <i class="nav-icon {{ $child['icon'] }}"></i>
                                    <p>{{ $child['label'] }}</p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @else
                <li class="nav-item">
                    <a href="{{ $item['url'] }}" class="nav-link {{ $item['is_active'] ? 'active' : '' }}">
                        <i class="nav-icon {{ $item['icon'] }}"></i>
                        <p>{{ $item['label'] }}</p>
                    </a>
                </li>
            @endif
        @endforeach
    @endforeach
@else
    <li class="nav-item">
        <a href="{{ route('dashbaord') }}" class="nav-link {{ Request::is('admin') ? 'active' : '' }}">
            <i class="nav-icon fas fa-home"></i>
            <p>
                {{ __('Core::dashboard.title') }}
            </p>
        </a>
    </li>

    {{-- Repli automatique si menu_items est vide ou non encore migrée --}}
    @foreach ($dynamicMenus as $menu)
        @includeIf($menu)
    @endforeach
@endif
