{{-- Gapp v3 --}}


@accessiblePermissions(['index-discussion', 'index-notification'])
@if($accessiblePermissions->isNotEmpty())
    @if($accessiblePermissions->count() === 1)
        {{-- Cas d’un seul élément accessible --}}
            @can('index-discussion')
            <li class="nav-item" id="menu-discussions">
                <a href="{{ route('discussions.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgNotification/discussions') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-comments"></i>
                    <p>{{__('PkgNotification::discussion.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-notification')
            <li class="nav-item" id="menu-notifications">
                <a href="{{ route('notifications.index') }}" 
                   class="nav-link {{ Request::is('admin/PkgNotification/notifications') ? 'active' : '' }}">
                    <i class="nav-icon fa-table"></i>
                    <p>{{__('PkgNotification::notification.plural')}}</p>
                </a>
            </li>
            @endcan

    @else
    <li id="menu-PkgNotification" class="nav-item has-treeview  {{ Request::is('admin/PkgNotification*') ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-link {{ Request::is('admin/PkgNotification*') ? 'active' : '' }}">
            <i class="nav-icon {{__('PkgNotification::PkgNotification.icon')}}"></i>
            <p>
                {{__('PkgNotification::PkgNotification.name')}}
                <i class="fas fa-angle-left right"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @can('index-discussion') 
            <li class="nav-item" id="menu-discussions">
                <a href="{{ route('discussions.index') }}" class="nav-link {{ Request::is('admin/PkgNotification/discussions') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-comments"></i>
                    <p>{{__('PkgNotification::discussion.plural')}}</p>
                </a>
            </li>
            @endcan
            @can('index-notification') 
            <li class="nav-item" id="menu-notifications">
                <a href="{{ route('notifications.index') }}" class="nav-link {{ Request::is('admin/PkgNotification/notifications') ? 'active' : '' }}">
                    <i class="nav-icon fa-table"></i>
                    <p>{{__('PkgNotification::notification.plural')}}</p>
                </a>
            </li>
            @endcan
        </ul>
    </li>
  @endif
@endif

