@extends('PkgRealisationProjets::realisationProjet._show')

@php
    $channel = $channel ?? 'realisationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'realisationProjet',
        'channel' => $channel,
        'titlePrefix' => __('PkgRealisationProjets::realisationProjet.singular'),
        'urls' => [
            'show' => route('realisationProjets.show', ['realisationProjet' => ':id']),
            'destroy' => route('realisationProjets.destroy', ['realisationProjet' => ':id']),
        ],
    ];
@endphp

@section('realisationProjet-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="mb-3" x-show="item.projet_card">
                <article class="projet-show-card" role="article">
                    <header class="projet-titre">
                        <h2 x-text="item.projet_card?.titre || item.affectation_label || '—'"></h2>
                        <small x-show="item.projet_card?.session_titre" x-text="'Session : ' + (item.projet_card?.session_titre || '')"></small>
                    </header>

                    <section class="projet-sections-grid"
                             x-show="item.projet_card?.travail_a_faire || item.projet_card?.critere_de_travail || (item.projet_card?.resources || []).length > 0">
                        <section class="projet-travail projet-section" x-show="item.projet_card?.travail_a_faire">
                            <h3>
                                <i class="fas fa-tasks" aria-hidden="true"></i>
                                <span>{{ __('Travail à faire') }}</span>
                            </h3>
                            <div class="projet-richtext" x-html="item.projet_card?.travail_a_faire || ''"></div>
                        </section>

                        <section class="projet-criteres projet-section" x-show="item.projet_card?.critere_de_travail">
                            <h3>
                                <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                                <span>{{ __('Critères de travail') }}</span>
                            </h3>
                            <div class="projet-richtext" x-html="item.projet_card?.critere_de_travail || ''"></div>
                        </section>

                        <section class="projet-ressources projet-section" x-show="(item.projet_card?.resources || []).length > 0">
                            <h3>
                                <i class="fas fa-link" aria-hidden="true"></i>
                                <span>{{ __('Ressources') }}</span>
                            </h3>
                            <ul class="projet-ressources-list">
                                <template x-for="res in (item.projet_card?.resources || [])" :key="res.id">
                                    <li>
                                        <template x-if="res.is_url">
                                            <a :href="res.lien" target="_blank" rel="noopener">
                                                <i class="fas fa-external-link-alt mr-1"></i>
                                                <span x-text="res.nom"></span>
                                            </a>
                                        </template>
                                        <template x-if="!res.is_url">
                                            <span x-text="res.nom || res.lien"></span>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </section>
                    </section>

                    <section class="projet-infos" x-show="item.projet_card?.deadline_human || item.projet_card?.deadline">
                        <span class="projet-deadline">
                            <i class="far fa-clock mr-1" aria-hidden="true"></i>
                            <span :title="item.projet_card?.deadline || ''" x-text="item.projet_card?.deadline_human || item.projet_card?.deadline"></span>
                        </span>
                    </section>

                    <footer class="projet-footer">
                        <i class="fas fa-user mr-1" aria-hidden="true"></i>
                        <strong>{{ __('PkgApprenants::apprenant.singular') }} :</strong>
                        <span x-text="item.projet_card?.apprenant_label || item.apprenant_label || '—'"></span>
                    </footer>
                </article>
            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.singular')) }}</small>
                        <span class="badge"
                              :style="'background-color: ' + (item.etat_badge?.hex || '#6c757d') + '; color: #fff;'"
                              x-text="item.etat_badge?.titre || item.etatsRealisationProjet_code || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.note_cache')) }}</small>
                        <template x-if="(item.note_summary?.bareme ?? 0) > 0">
                            <div>
                                <strong x-text="(item.note_summary?.note ?? 0) + ' / ' + (item.note_summary?.bareme ?? 0)"></strong>
                                <small class="text-muted ml-1"
                                       x-show="item.note_summary?.note_sur_echelle !== null && item.note_summary?.note_sur_echelle !== undefined"
                                       x-text="item.note_summary.note_sur_echelle + ' / ' + item.note_summary.echelle"></small>
                            </div>
                        </template>
                        <template x-if="!((item.note_summary?.bareme ?? 0) > 0)">
                            <span>—</span>
                        </template>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.progression_validation_cache')) }}</small>
                        <div class="progress progress-sm mt-1" style="height: 0.85rem;">
                            <div class="progress-bar bg-success" :style="'width: ' + (item.progression?.validation ?? 0) + '%'"></div>
                            <div class="progress-bar bg-danger"
                                 x-show="(item.progression?.non_valide ?? 0) > 0"
                                 :style="'width: ' + (item.progression?.non_valide ?? 0) + '%'"></div>
                        </div>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_debut')) }}</small>
                        <span x-text="item.date_debut || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_fin')) }}</small>
                        <span x-text="item.date_fin || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>
            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.livrablesRealisations_count ?? 0"></span>
                    </div>
                </div>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.evaluationRealisationProjets_count ?? 0"></span>
                    </div>
                </div>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100 d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.plural')) }}</small>
                            <span class="badge badge-info" x-text="relations.realisationTaches_count ?? 0"></span>
                        </div>
                        <template x-if="item.realisation_taches_url">
                            <a :href="item.realisation_taches_url" class="btn btn-xs btn-outline-info">
                                <i class="fas fa-tasks mr-1"></i>{{ __('Ouvrir') }}
                            </a>
                        </template>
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
@endsection