{{-- Gapp v3 --}}


@accessiblePermissions(['index-sessionFormation', 'index-sessionValidation', 'index-workflowValidationSession'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-sessionFormation')
            <li class="nav-item" id="menu-sessionFormations">
                <a href="{{ route('sessionFormations.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgSessions/sessionFormations') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgSessions::sessionFormation.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-sessionValidation')
            <li class="nav-item" id="menu-sessionValidations">
                <a href="{{ route('sessionValidations.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgSessions/sessionValidations') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-check-double"></i>
                    <p>{{__('PkgSessions::sessionValidation.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-workflowValidationSession')
            <li class="nav-item" id="menu-workflowValidationSessions">
                <a href="{{ route('workflowValidationSessions.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgSessions/workflowValidationSessions') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-stream"></i>
                    <p>{{__('PkgSessions::workflowValidationSession.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-PkgSessions" class="nav-item has-treeview  {{ Request::is('admin/PkgSessions*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgSessions*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgSessions::PkgSessions.icon')}}"></i>
            <p>
                {{__('PkgSessions::PkgSessions.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-sessionFormation') 
            <li class="nav-item" id="menu-sessionFormations">
                <a href="{{ route('sessionFormations.index') }}" class="nav-link {{ Request::is('admin/PkgSessions/sessionFormations') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgSessions::sessionFormation.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-sessionValidation') 
            <li class="nav-item" id="menu-sessionValidations">
                <a href="{{ route('sessionValidations.index') }}" class="nav-link {{ Request::is('admin/PkgSessions/sessionValidations') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-check-double"></i>
                    <p>{{__('PkgSessions::sessionValidation.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-workflowValidationSession') 
            <li class="nav-item" id="menu-workflowValidationSessions">
                <a href="{{ route('workflowValidationSessions.index') }}" class="nav-link {{ Request::is('admin/PkgSessions/workflowValidationSessions') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-stream"></i>
                    <p>{{__('PkgSessions::workflowValidationSession.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

