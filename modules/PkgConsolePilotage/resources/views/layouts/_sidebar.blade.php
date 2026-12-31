{{-- Gapp v3 --}}


@accessiblePermissions([])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}

    @else
    <li id="menu-PkgConsolePilotage" class="nav-item has-treeview  {{ Request::is('admin/PkgConsolePilotage*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgConsolePilotage*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgConsolePilotage::PkgConsolePilotage.icon')}}"></i>
            <p>
                {{__('PkgConsolePilotage::PkgConsolePilotage.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
        </ul>
    </li>
  @endif
@endif

