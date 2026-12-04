@php
    $detailModalConfig = [
        'entity' => 'nationalite',
        'titlePrefix' => __('PkgApprenants::nationalite.singular'),
        'urls' => [
            'show' => route('nationalites.show', ['nationalite' => ':id']),
            'destroy' => route('nationalites.destroy', ['nationalite' => ':id']),
        ],
    ];
@endphp

<div id="nationalite-show-modal"
     class="iziModal"
     x-data='entityDetailModal(@json($detailModalConfig))'
     x-cloak>
    <div id="nationalite-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
                <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::nationalite.code')) }}</small>
                        <span x-text="item.code || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::nationalite.nom')) }}</small>
                        <span x-text="item.nom || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::nationalite.description')) }}</small>
                        <div style="white-space: pre-line;" x-text="item.description || '—'"></div>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::nationalite.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::apprenant.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.apprenants_count ?? item.apprenants_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.apprenants_preview || []).length > 0">
                    <div class="col-12 mb-3 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprenants::apprenant.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="apprenant in relations.apprenants_preview" :key="apprenant.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <span x-text="apprenant.nom_complet || ('#' + apprenant.id)"></span>
                                        <span class="badge badge-secondary" x-text="apprenant.matricule || '—'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-default" @click="close()">
                {{ __('Core::msg.cancel') }}
            </button>
            <div>
                <button type="button"
                        class="btn btn-outline-danger mr-2"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash mr-1"></i> {{ __('Core::msg.delete') }}
                </button>
                <button type="button"
                        class="btn btn-info"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen-square mr-1"></i> {{ __('Core::msg.edit') }}
                </button>
            </div>
        </div>
    </div>
</div>
