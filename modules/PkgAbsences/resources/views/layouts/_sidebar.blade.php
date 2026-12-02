{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}


@accessiblePermissions([])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}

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
        </ul>
    </li>
  @endif
@endif

