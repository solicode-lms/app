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

<div id="nationalite-show-modal" class="iziModal" data-gapp-modal="nationalite-show">
    <div id="nationalite-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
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
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgApprenants::nationalite.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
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
                    <div class="col-12 mb-2 px-2">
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

        <div class="modal-footer px-0 pb-0 pt-3 mt-2 border-top d-flex justify-content-between align-items-center">
            <div>
                <button type="button"
                        class="btn btn-outline-danger"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash mr-1"></i> {{ __('Core::msg.delete') }}
                </button>
            </div>
            <div>
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="button"
                        class="btn btn-info ml-2"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen-square mr-1"></i> {{ __('Core::msg.edit') }}
                </button>
            </div>
        </div>
    </div>
</div>
