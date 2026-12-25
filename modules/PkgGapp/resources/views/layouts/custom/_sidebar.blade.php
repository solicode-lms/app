@extends('PkgGapp::layouts._sidebar')

@if(Auth::check() && Auth::user()->hasAnyRole(['root', \Modules\PkgAutorisation\Models\Role::GAPP_ROLE, \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE]))
    <li class="nav-item" id="menu-gappStudio">
        <a href="{{ route('gappStudio.index') }}" class="nav-link {{ Request::is('admin/PkgGapp/studio*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-cubes text-info"></i>
            <p>{{ __('Gapp Studio') }}</p>
        </a>
    </li>
@endif
