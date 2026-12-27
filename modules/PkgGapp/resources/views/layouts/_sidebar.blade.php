{{-- Gapp v3 --}}


@accessiblePermissions(['index-catalogueDirective', 'index-gappEntity'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-catalogueDirective')
            <li class="nav-item" id="menu-catalogueDirectives">
                <a href="{{ route('catalogueDirectives.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgGapp/catalogueDirectives') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-book-open"></i>
                    <p>{{__('PkgGapp::catalogueDirective.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-gappEntity')
            <li class="nav-item" id="menu-gappEntities">
                <a href="{{ route('gappEntities.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgGapp/gappEntities') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-cubes"></i>
                    <p>{{__('PkgGapp::gappEntity.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-PkgGapp" class="nav-item has-treeview  {{ Request::is('admin/PkgGapp*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgGapp*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgGapp::PkgGapp.icon')}}"></i>
            <p>
                {{__('PkgGapp::PkgGapp.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-catalogueDirective') 
            <li class="nav-item" id="menu-catalogueDirectives">
                <a href="{{ route('catalogueDirectives.index') }}" class="nav-link {{ Request::is('admin/PkgGapp/catalogueDirectives') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-book-open"></i>
                    <p>{{__('PkgGapp::catalogueDirective.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-gappEntity') 
            <li class="nav-item" id="menu-gappEntities">
                <a href="{{ route('gappEntities.index') }}" class="nav-link {{ Request::is('admin/PkgGapp/gappEntities') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-cubes"></i>
                    <p>{{__('PkgGapp::gappEntity.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

