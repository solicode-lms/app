{{-- Gapp v3 --}}


@accessiblePermissions(['index-widget'])
@if($accessiblePermissions->isNotEmpty())
    @can('index-widget')
    <li class="nav-item" id="menu-widgets">
        <a href="{{ route('widgets.index') }}" 
           class="nav-link {{ Request::is('admin/PkgWidgets/widgets') ? 'active' : '' }}">
            <i class="nav-icon fas fa-chart-bar"></i>
            <p>{{__('PkgWidgets::widget.plural')}}</p>
        </a>
    </li>
    @endcan
@endif

