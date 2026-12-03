{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}


@accessiblePermissions(['index-emploiTemp', 'index-seanceFormation', 'index-presence', 'index-presenceTacheAbsence'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-emploiTemp')
            <li class="nav-item" id="menu-emploiTemps">
                <a href="{{ route('emploiTemps.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgAbsences/emploiTemps') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-calendar-alt"></i>
                    <p>{{__('PkgAbsences::emploiTemp.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-seanceFormation')
            <li class="nav-item" id="menu-seanceFormations">
                <a href="{{ route('seanceFormations.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgAbsences/seanceFormations') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-chalkboard-teacher"></i>
                    <p>{{__('PkgAbsences::seanceFormation.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-presence')
            <li class="nav-item" id="menu-presences">
                <a href="{{ route('presences.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgAbsences/presences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-check"></i>
                    <p>{{__('PkgAbsences::presence.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-presenceTacheAbsence')
            <li class="nav-item" id="menu-presenceTacheAbsences">
                <a href="{{ route('presenceTacheAbsences.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgAbsences/presenceTacheAbsences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgAbsences::presenceTacheAbsence.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-PkgAbsences" class="nav-item has-treeview  {{ Request::is('admin/PkgAbsences*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgAbsences*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgAbsences::PkgAbsences.icon')}}"></i>
            <p>
                {{__('PkgAbsences::PkgAbsences.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-emploiTemp') 
            <li class="nav-item" id="menu-emploiTemps">
                <a href="{{ route('emploiTemps.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/emploiTemps') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-calendar-alt"></i>
                    <p>{{__('PkgAbsences::emploiTemp.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-seanceFormation') 
            <li class="nav-item" id="menu-seanceFormations">
                <a href="{{ route('seanceFormations.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/seanceFormations') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-chalkboard-teacher"></i>
                    <p>{{__('PkgAbsences::seanceFormation.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-presence') 
            <li class="nav-item" id="menu-presences">
                <a href="{{ route('presences.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/presences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-check"></i>
                    <p>{{__('PkgAbsences::presence.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-presenceTacheAbsence') 
            <li class="nav-item" id="menu-presenceTacheAbsences">
                <a href="{{ route('presenceTacheAbsences.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/presenceTacheAbsences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgAbsences::presenceTacheAbsence.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

