{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'suiviAccompagnement';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'suiviAccompagnement',
        'channel' => $channel,
        'titlePrefix' => __('PkgTableauBord::suiviAccompagnement.singular'),
        'urls' => [
            'show' => route('suiviAccompagnements.show', ['suiviAccompagnement' => ':id']),
            'destroy' => route('suiviAccompagnements.destroy', ['suiviAccompagnement' => ':id']),
        ],
    ];
@endphp

@section('suiviAccompagnement-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Cible') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}</small>
                        <span x-text="item.realisationTache_id || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.singular')) }}</small>
                        <span x-text="item.formateur_nom || '—'"></span>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Accompagnement') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')) }}</small>
                        <span x-text="item.type_remediation || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')) }}</small>
                        <span class="badge"
                              :class="item.est_traite ? 'badge-success' : 'badge-secondary'"
                              x-text="item.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.traite_le')) }}</small>
                        <span x-text="item.traite_le || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.diagnostic')) }}</small>
                        <div class="richtext-preview" x-html="item.diagnostic ? item.diagnostic : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.constat_accompagnement')) }}</small>
                        <div class="richtext-preview" x-html="item.constat_accompagnement ? item.constat_accompagnement : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_resolu')) }}</small>
                        <span class="badge"
                              :class="item.est_resolu ? 'badge-success' : 'badge-secondary'"
                              x-text="item.est_resolu ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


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
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['suiviAccompagnement-show']);
        }, $__env, $__env))();
    }
@endphp
