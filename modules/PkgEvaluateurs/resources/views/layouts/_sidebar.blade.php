{{-- Gapp v3 --}}


@accessiblePermissions(['index-evaluateur'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-evaluateur')
            <li class="nav-item" id="menu-evaluateurs">
                <a href="{{ route('evaluateurs.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgEvaluateurs/evaluateurs') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-check"></i>
                    <p>{{__('PkgEvaluateurs::evaluateur.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-PkgEvaluateurs" class="nav-item has-treeview  {{ Request::is('admin/PkgEvaluateurs*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgEvaluateurs*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgEvaluateurs::PkgEvaluateurs.icon')}}"></i>
            <p>
                {{__('PkgEvaluateurs::PkgEvaluateurs.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-evaluateur') 
            <li class="nav-item" id="menu-evaluateurs">
                <a href="{{ route('evaluateurs.index') }}" class="nav-link {{ Request::is('admin/PkgEvaluateurs/evaluateurs') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-check"></i>
                    <p>{{__('PkgEvaluateurs::evaluateur.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

