{{-- Gapp v3 --}}

@accessiblePermissions(['index-widgetUtilisateur', 'index-widget'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        @can('index-widgetUtilisateur')
        <li class="nav-item" id="menu-widgetUtilisateurs">
            <a href="{{ route('widgetUtilisateurs.index') }}"
               class="nav-link {{ Request::is('admin/PkgWidgets/widgetUtilisateurs') ? 'active' : '' }}">
                <i class="nav-icon fas fa-chart-pie"></i>
                <p>{{ __('PkgWidgets::widgetUtilisateur.plural') }}</p>
            </a>
        </li>
        @endcan
        @can('index-widget')
        <li class="nav-item" id="menu-widgets">
            <a href="{{ route('widgets.index') }}"
               class="nav-link {{ Request::is('admin/PkgWidgets/widgets') ? 'active' : '' }}">
                <i class="nav-icon fas fa-chart-bar"></i>
                <p>{{ __('PkgWidgets::widget.plural') }}</p>
            </a>
        </li>
        @endcan
    @else
    <li id="menu-PkgWidgets" class="nav-item has-treeview {{ Request::is('admin/PkgWidgets*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ Request::is('admin/PkgWidgets*') ? 'active' : '' }}">
            <i class="nav-icon {{ __('PkgWidgets::PkgWidgets.icon') }}"></i>
            <p>
                {{ __('PkgWidgets::PkgWidgets.name') }}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-widgetUtilisateur')
            <li class="nav-item" id="menu-widgetUtilisateurs">
                <a href="{{ route('widgetUtilisateurs.index') }}" class="nav-link {{ Request::is('admin/PkgWidgets/widgetUtilisateurs') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-chart-pie"></i>
                    <p>{{ __('PkgWidgets::widgetUtilisateur.plural') }}</p>
                </a>
            </li>
            @endcan
            @can('index-widget')
            <li class="nav-item" id="menu-widgets">
                <a href="{{ route('widgets.index') }}" class="nav-link {{ Request::is('admin/PkgWidgets/widgets') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-chart-bar"></i>
                    <p>{{ __('PkgWidgets::widget.plural') }}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
    @endif
@endif
