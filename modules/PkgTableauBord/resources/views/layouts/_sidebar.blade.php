{{-- Gapp v3 --}}


@accessiblePermissions(['index-bordereauxOfficiel', 'index-logActiviteFormateur', 'index-suiviAccompagnement'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-bordereauxOfficiel')
            <li class="nav-item" id="menu-bordereauxOfficiels">
                <a href="{{ route('bordereauxOfficiels.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgTableauBord/bordereauxOfficiels') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgTableauBord::bordereauxOfficiel.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-logActiviteFormateur')
            <li class="nav-item" id="menu-logActiviteFormateurs">
                <a href="{{ route('logActiviteFormateurs.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgTableauBord/logActiviteFormateurs') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgTableauBord::logActiviteFormateur.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-suiviAccompagnement')
            <li class="nav-item" id="menu-suiviAccompagnements">
                <a href="{{ route('suiviAccompagnements.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgTableauBord/suiviAccompagnements') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgTableauBord::suiviAccompagnement.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-PkgTableauBord" class="nav-item has-treeview  {{ Request::is('admin/PkgTableauBord*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgTableauBord*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgTableauBord::PkgTableauBord.icon')}}"></i>
            <p>
                {{__('PkgTableauBord::PkgTableauBord.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-bordereauxOfficiel') 
            <li class="nav-item" id="menu-bordereauxOfficiels">
                <a href="{{ route('bordereauxOfficiels.index') }}" class="nav-link {{ Request::is('admin/PkgTableauBord/bordereauxOfficiels') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgTableauBord::bordereauxOfficiel.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-logActiviteFormateur') 
            <li class="nav-item" id="menu-logActiviteFormateurs">
                <a href="{{ route('logActiviteFormateurs.index') }}" class="nav-link {{ Request::is('admin/PkgTableauBord/logActiviteFormateurs') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgTableauBord::logActiviteFormateur.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-suiviAccompagnement') 
            <li class="nav-item" id="menu-suiviAccompagnements">
                <a href="{{ route('suiviAccompagnements.index') }}" class="nav-link {{ Request::is('admin/PkgTableauBord/suiviAccompagnements') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgTableauBord::suiviAccompagnement.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

