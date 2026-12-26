@extends('PkgAutorisation::role._table')

@section('role-actions-secondary')
    <template x-if="permissions.edit">
        <a :href="'{{ route('roles.permissionsMatrix') }}?role_id=' + item.id"
           class="aui-btn aui-btn-soft aui-btn-icon-sm"
           title="{{ __('Gérer les permissions') }}">
            <i class="fas fa-shield-alt"></i>
        </a>
    </template>
@endsection
