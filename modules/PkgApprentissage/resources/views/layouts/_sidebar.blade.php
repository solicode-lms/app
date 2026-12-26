{{-- Gapp v3 --}}


@accessiblePermissions(['index-realisationCompetence', 'index-realisationMicroCompetence', 'index-realisationModule'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-realisationCompetence')
            <li class="nav-item" id="menu-realisationCompetences">
                <a href="{{ route('realisationCompetences.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgApprentissage/realisationCompetences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-award"></i>
                    <p>{{__('PkgApprentissage::realisationCompetence.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-realisationMicroCompetence')
            <li class="nav-item" id="menu-realisationMicroCompetences">
                <a href="{{ route('realisationMicroCompetences.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgApprentissage/realisationMicroCompetences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-certificate"></i>
                    <p>{{__('PkgApprentissage::realisationMicroCompetence.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-realisationModule')
            <li class="nav-item" id="menu-realisationModules">
                <a href="{{ route('realisationModules.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgApprentissage/realisationModules') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-medal"></i>
                    <p>{{__('PkgApprentissage::realisationModule.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-PkgApprentissage" class="nav-item has-treeview  {{ Request::is('admin/PkgApprentissage*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgApprentissage*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgApprentissage::PkgApprentissage.icon')}}"></i>
            <p>
                {{__('PkgApprentissage::PkgApprentissage.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-realisationCompetence') 
            <li class="nav-item" id="menu-realisationCompetences">
                <a href="{{ route('realisationCompetences.index') }}" class="nav-link {{ Request::is('admin/PkgApprentissage/realisationCompetences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-award"></i>
                    <p>{{__('PkgApprentissage::realisationCompetence.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-realisationMicroCompetence') 
            <li class="nav-item" id="menu-realisationMicroCompetences">
                <a href="{{ route('realisationMicroCompetences.index') }}" class="nav-link {{ Request::is('admin/PkgApprentissage/realisationMicroCompetences') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-certificate"></i>
                    <p>{{__('PkgApprentissage::realisationMicroCompetence.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-realisationModule') 
            <li class="nav-item" id="menu-realisationModules">
                <a href="{{ route('realisationModules.index') }}" class="nav-link {{ Request::is('admin/PkgApprentissage/realisationModules') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-medal"></i>
                    <p>{{__('PkgApprentissage::realisationModule.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

