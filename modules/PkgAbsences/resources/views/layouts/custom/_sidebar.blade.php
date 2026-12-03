@accessiblePermissions(['index-emploiTemp', 'index-seancePlanning', 'index-seanceFormation', 'index-presence'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        @can('index-presence')
        <li class="nav-item" id="menu-presences">
            <a href="{{ route('presences.index') }}"
               class="nav-link {{ Request::is('admin/PkgAbsences/presences*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-user-check"></i>
                <p>Présences &amp; Absences</p>
            </a>
        </li>
        @endcan
        @can('index-seanceFormation')
        <li class="nav-item" id="menu-seanceFormations">
            <a href="{{ route('seanceFormations.index') }}"
               class="nav-link {{ Request::is('admin/PkgAbsences/seanceFormations*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-chalkboard-teacher"></i>
                <p>Séances de formation</p>
            </a>
        </li>
        @endcan
        @can('index-seancePlanning')
        <li class="nav-item" id="menu-seancePlannings">
            <a href="{{ route('seancePlannings.index') }}"
               class="nav-link {{ Request::is('admin/PkgAbsences/seancePlannings*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-clock"></i>
                <p>Séances planifiées</p>
            </a>
        </li>
        @endcan
        @can('index-emploiTemp')
        <li class="nav-item" id="menu-emploiTemps">
            <a href="{{ route('emploiTemps.index') }}"
               class="nav-link {{ Request::is('admin/PkgAbsences/emploiTemps*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-calendar-alt"></i>
                <p>Emplois du temps</p>
            </a>
        </li>
        @endcan
    @else
    <li id="menu-PkgAbsences" class="nav-item has-treeview {{ Request::is('admin/PkgAbsences*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ Request::is('admin/PkgAbsences*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-user-clock"></i>
            <p>
                Gestion d'absences
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-emploiTemp')
            <li class="nav-item" id="menu-emploiTemps">
                <a href="{{ route('emploiTemps.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/emploiTemps*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-calendar-alt"></i>
                    <p>Emplois du temps</p>
                </a>
            </li>
            @endcan
            @can('index-seancePlanning')
            <li class="nav-item" id="menu-seancePlannings">
                <a href="{{ route('seancePlannings.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/seancePlannings*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-clock"></i>
                    <p>Séances planifiées</p>
                </a>
            </li>
            @endcan
            @can('index-seanceFormation')
            <li class="nav-item" id="menu-seanceFormations">
                <a href="{{ route('seanceFormations.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/seanceFormations*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-chalkboard-teacher"></i>
                    <p>Séances de formation</p>
                </a>
            </li>
            @endcan
            @can('index-presence')
            <li class="nav-item" id="menu-presences">
                <a href="{{ route('presences.index') }}" class="nav-link {{ Request::is('admin/PkgAbsences/presences*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-check"></i>
                    <p>Présences &amp; Absences</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
    @endif
@endif
