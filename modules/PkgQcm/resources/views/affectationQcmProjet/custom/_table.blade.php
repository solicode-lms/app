@extends('PkgQcm::affectationQcmProjet._table')

@section('affectationQcmProjet-actions-secondary')
    <template x-if="permissions.edit && canItem('update', item.id)">
        <a :href="'{{ route('affectationQcmProjets.prompt', ['id' => ':id']) }}'.replace(':id', item.id)"
           class="aui-btn aui-btn-soft aui-btn-icon-sm"
           title="{{ __('Générer un prompt IA') }}">
            <i class="fas fa-robot"></i>
        </a>
    </template>
@endsection
