@extends('PkgQcm::affectationQcmProjet._table')

@section('affectationQcmProjet-actions-secondary')
    <template x-if="permissions.edit && canItem('update', item.id)">
        <button type="button"
                @click.prevent="window.dispatchEvent(new CustomEvent('pkgqcm-open-ia-prompt', { detail: { id: item.id, title: item.qcm_titre || item.qcm_toString || 'QCM' } }))"
                title="Générer un prompt IA"
                class="aui-btn aui-btn-soft aui-btn-icon-sm">
            <i class="fas fa-robot"></i>
        </button>
    </template>
@endsection
