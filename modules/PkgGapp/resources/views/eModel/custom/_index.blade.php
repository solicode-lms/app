@extends('PkgGapp::eModel._index')

@section('eModel-index')
    @if(empty($isMany) && Auth::check() && Auth::user()->hasAnyRole(['root', \Modules\PkgAutorisation\Models\Role::GAPP_ROLE, \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE]))
        <div class="mb-3 flex justify-end">
            <a href="{{ route('gappStudio.index') }}" class="aui-btn aui-btn-soft aui-btn-sm">
                <i class="fas fa-cubes"></i>
                <span>{{ __('Ouvrir Gapp Studio (3 volets)') }}</span>
            </a>
        </div>
    @endif
    @parent
@endsection
