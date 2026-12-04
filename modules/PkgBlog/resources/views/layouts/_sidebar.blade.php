{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}


@accessiblePermissions([])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}

    @else
    <li id="menu-PkgBlog" class="nav-item has-treeview  {{ Request::is('admin/PkgBlog*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgBlog*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgBlog::PkgBlog.icon')}}"></i>
            <p>
                {{__('PkgBlog::PkgBlog.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
        </ul>
    </li>
  @endif
@endif

