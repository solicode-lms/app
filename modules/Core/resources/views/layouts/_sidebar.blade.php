{{-- Gapp v3 --}}


@accessiblePermissions(['index-menuItem', 'index-sysColor'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-menuItem')
            <li class="nav-item" id="menu-menuItems">
                <a href="{{ route('menuItems.index') }}" 
                   class="nav-link {{ Request::is('admin/Core/menuItems') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('Core::menuItem.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-sysColor')
            <li class="nav-item" id="menu-sysColors">
                <a href="{{ route('sysColors.index') }}" 
                   class="nav-link {{ Request::is('admin/Core/sysColors') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-palette"></i>
                    <p>{{__('Core::sysColor.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-Core" class="nav-item has-treeview  {{ Request::is('admin/Core*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/Core*') ? 'active' : '' }}">
            <i class="nav-icon {{__('Core::Core.icon')}}"></i>
            <p>
                {{__('Core::Core.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-menuItem') 
            <li class="nav-item" id="menu-menuItems">
                <a href="{{ route('menuItems.index') }}" class="nav-link {{ Request::is('admin/Core/menuItems') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('Core::menuItem.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-sysColor') 
            <li class="nav-item" id="menu-sysColors">
                <a href="{{ route('sysColors.index') }}" class="nav-link {{ Request::is('admin/Core/sysColors') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-palette"></i>
                    <p>{{__('Core::sysColor.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

