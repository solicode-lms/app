@if(Auth::check() && Auth::user()->hasAnyRole(['root', \Modules\PkgAutorisation\Models\Role::GAPP_ROLE, \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE]))
    <div class="aui-crud-subbar-label">
        <i class="fas fa-cubes text-[11px]"></i>
        <span>{{ __('Atelier Gapp') }}</span>
    </div>

    <div class="aui-crud-subbar-group">
        <a href="{{ route('gappStudio.index') }}" class="aui-btn aui-btn-soft aui-btn-sm">
            <i class="fas fa-cubes"></i>
            <span>{{ __('Ouvrir Gapp Studio (3 volets)') }}</span>
        </a>
    </div>
@endif
