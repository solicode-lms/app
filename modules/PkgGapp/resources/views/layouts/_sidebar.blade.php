{{-- Gapp v3 --}}


@accessiblePermissions(['index-catalogueDirective', 'index-ficheIaDirective', 'index-gappAppliedDirective', 'index-gappEntity', 'index-gappMixin', 'index-gappPackage'])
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
            @can('index-ficheIaDirective')
            <li class="nav-item" id="menu-ficheIaDirectives">
                <a href="{{ route('ficheIaDirectives.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgGapp/ficheIaDirectives') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-robot"></i>
                    <p>{{__('PkgGapp::ficheIaDirective.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-gappAppliedDirective')
            <li class="nav-item" id="menu-gappAppliedDirectives">
                <a href="{{ route('gappAppliedDirectives.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgGapp/gappAppliedDirectives') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-sliders-h"></i>
                    <p>{{__('PkgGapp::gappAppliedDirective.plural')}}</p>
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
            @can('index-gappMixin')
            <li class="nav-item" id="menu-gappMixins">
                <a href="{{ route('gappMixins.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgGapp/gappMixins') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-layer-group"></i>
                    <p>{{__('PkgGapp::gappMixin.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-gappPackage')
            <li class="nav-item" id="menu-gappPackages">
                <a href="{{ route('gappPackages.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgGapp/gappPackages') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-box-open"></i>
                    <p>{{__('PkgGapp::gappPackage.plural')}}</p>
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
            @can('index-ficheIaDirective') 
            <li class="nav-item" id="menu-ficheIaDirectives">
                <a href="{{ route('ficheIaDirectives.index') }}" class="nav-link {{ Request::is('admin/PkgGapp/ficheIaDirectives') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-robot"></i>
                    <p>{{__('PkgGapp::ficheIaDirective.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-gappAppliedDirective') 
            <li class="nav-item" id="menu-gappAppliedDirectives">
                <a href="{{ route('gappAppliedDirectives.index') }}" class="nav-link {{ Request::is('admin/PkgGapp/gappAppliedDirectives') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-sliders-h"></i>
                    <p>{{__('PkgGapp::gappAppliedDirective.plural')}}</p>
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
            @can('index-gappMixin') 
            <li class="nav-item" id="menu-gappMixins">
                <a href="{{ route('gappMixins.index') }}" class="nav-link {{ Request::is('admin/PkgGapp/gappMixins') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-layer-group"></i>
                    <p>{{__('PkgGapp::gappMixin.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-gappPackage') 
            <li class="nav-item" id="menu-gappPackages">
                <a href="{{ route('gappPackages.index') }}" class="nav-link {{ Request::is('admin/PkgGapp/gappPackages') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-box-open"></i>
                    <p>{{__('PkgGapp::gappPackage.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

