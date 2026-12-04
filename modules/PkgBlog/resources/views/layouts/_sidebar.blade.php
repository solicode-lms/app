{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}


@accessiblePermissions(['index-categorie', 'index-tag', 'index-article'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-categorie')
            <li class="nav-item" id="menu-categories">
                <a href="{{ route('categories.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgBlog/categories') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgBlog::categorie.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-tag')
            <li class="nav-item" id="menu-tags">
                <a href="{{ route('tags.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgBlog/tags') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgBlog::tag.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-article')
            <li class="nav-item" id="menu-articles">
                <a href="{{ route('articles.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgBlog/articles') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgBlog::article.plural')}}</p>
                </a>
            </li>
            @endcan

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
            @can('index-categorie') 
            <li class="nav-item" id="menu-categories">
                <a href="{{ route('categories.index') }}" class="nav-link {{ Request::is('admin/PkgBlog/categories') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgBlog::categorie.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-tag') 
            <li class="nav-item" id="menu-tags">
                <a href="{{ route('tags.index') }}" class="nav-link {{ Request::is('admin/PkgBlog/tags') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgBlog::tag.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-article') 
            <li class="nav-item" id="menu-articles">
                <a href="{{ route('articles.index') }}" class="nav-link {{ Request::is('admin/PkgBlog/articles') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                    <p>{{__('PkgBlog::article.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

