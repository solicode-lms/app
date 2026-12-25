@extends('PkgGapp::eModel._index')

@section('eModel-index')
    @if(empty($isMany) && Auth::check() && Auth::user()->hasAnyRole(['root', \Modules\PkgAutorisation\Models\Role::GAPP_ROLE, \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE]))
        <div class="px-3 pt-2">
            <a href="{{ route('gappStudio.index') }}" class="btn btn-sm btn-outline-info">
                <i class="fas fa-cubes mr-1"></i>{{ __('Ouvrir Gapp Studio (3 volets)') }}
            </a>
        </div>
    @endif
    @parent
@endsection
