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
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgRealisationProjets::realisationProjet.singular')"
    size="xl"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div x-show="item.projet_card">
                <article class="aui-card overflow-hidden" role="article">
                    <header class="aui-card-header flex-col items-start gap-1">
                        <h2 class="text-base font-semibold" style="color: var(--aui-text);" x-text="item.projet_card?.titre || item.affectation_label || '—'"></h2>
                        <small class="text-xs" style="color: var(--aui-text-muted);" x-show="item.projet_card?.session_titre" x-text="'Session : ' + (item.projet_card?.session_titre || '')"></small>
                    </header>

                    <div class="aui-card-body space-y-4 p-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2"
                             x-show="item.projet_card?.travail_a_faire || item.projet_card?.critere_de_travail || (item.projet_card?.resources || []).length > 0">
                            <section class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);" x-show="item.projet_card?.travail_a_faire">
                                <h3 class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                                    <i class="fas fa-tasks" aria-hidden="true"></i>
                                    <span>{{ __('Travail à faire') }}</span>
                                </h3>
                                <div class="richtext-preview text-xs leading-relaxed" style="color: var(--aui-text);" x-html="item.projet_card?.travail_a_faire || ''"></div>
                            </section>

                            <section class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);" x-show="item.projet_card?.critere_de_travail">
                                <h3 class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                                    <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                                    <span>{{ __('Critères de travail') }}</span>
                                </h3>
                                <div class="richtext-preview text-xs leading-relaxed" style="color: var(--aui-text);" x-html="item.projet_card?.critere_de_travail || ''"></div>
                            </section>

                            <section class="rounded-lg border p-3 md:col-span-2" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);" x-show="(item.projet_card?.resources || []).length > 0">
                                <h3 class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                                    <i class="fas fa-link" aria-hidden="true"></i>
                                    <span>{{ __('Ressources') }}</span>
                                </h3>
                                <ul class="flex flex-wrap gap-2 text-xs">
                                    <template x-for="res in (item.projet_card?.resources || [])" :key="res.id">
                                        <li>
                                            <template x-if="res.is_url">
                                                <a :href="res.lien" target="_blank" rel="noopener" class="aui-btn aui-btn-soft aui-btn-xs">
                                                    <i class="fas fa-external-link-alt"></i>
                                                    <span x-text="res.nom"></span>
                                                </a>
                                            </template>
                                            <template x-if="!res.is_url">
                                                <span class="aui-badge aui-badge-neutral" x-text="res.nom || res.lien"></span>
                                            </template>
                                        </li>
                                    </template>
                                </ul>
                            </section>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3 text-xs" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                            <div>
                                <i class="fas fa-user mr-1" aria-hidden="true"></i>
                                <strong>{{ __('PkgApprenants::apprenant.singular') }} :</strong>
                                <span x-text="item.projet_card?.apprenant_label || item.apprenant_label || '—'"></span>
                            </div>
                            <span class="aui-badge aui-badge-neutral aui-tabular" x-show="item.projet_card?.deadline_human || item.projet_card?.deadline">
                                <i class="far fa-clock" aria-hidden="true"></i>
                                <span :title="item.projet_card?.deadline || ''" x-text="item.projet_card?.deadline_human || item.projet_card?.deadline"></span>
                            </span>
                        </div>
                    </div>
                </article>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.singular')) }}</div>
                    <span class="aui-badge"
                          :style="{ backgroundColor: item.etat_badge?.hex || 'var(--aui-status-neutral)', color: 'var(--aui-text-inverse)' }"
                          x-text="item.etat_badge?.titre || item.etatsRealisationProjet_code || '—'"></span>
                </div>

                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.note_cache')) }}</div>
                    <template x-if="(item.note_summary?.bareme ?? 0) > 0">
                        <div class="aui-tabular text-sm">
                            <strong style="color: var(--aui-text);" x-text="(item.note_summary?.note ?? 0) + ' / ' + (item.note_summary?.bareme ?? 0)"></strong>
                            <span class="ml-1 text-xs" style="color: var(--aui-text-muted);"
                                  x-show="item.note_summary?.note_sur_echelle !== null && item.note_summary?.note_sur_echelle !== undefined"
                                  x-text="item.note_summary.note_sur_echelle + ' / ' + item.note_summary.echelle"></span>
                        </div>
                    </template>
                    <template x-if="!((item.note_summary?.bareme ?? 0) > 0)">
                        <span style="color: var(--aui-text-muted);">—</span>
                    </template>
                </div>

                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1.5 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.progression_validation_cache')) }}</div>
                    <div class="flex h-2.5 w-full overflow-hidden rounded-full" style="background-color: var(--aui-border);">
                        <div style="background-color: var(--aui-status-success);" :style="{ width: (item.progression?.validation ?? 0) + '%' }"></div>
                        <div x-show="(item.progression?.non_valide ?? 0) > 0"
                             style="background-color: var(--aui-status-danger);"
                             :style="{ width: (item.progression?.non_valide ?? 0) + '%' }"></div>
                    </div>
                </div>

                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_debut')) }}</div>
                    <span class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.date_debut || '—'"></span>
                </div>

                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.date_fin')) }}</div>
                    <span class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.date_fin || '—'"></span>
                </div>

                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.reference')) }}</div>
                    <span class="aui-badge aui-badge-neutral font-mono" x-text="item.reference || '—'"></span>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.plural')) }}</div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.livrablesRealisations_count ?? 0"></span>
                </div>
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationProjet.plural')) }}</div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.evaluationRealisationProjets_count ?? 0"></span>
                </div>
                <div class="flex items-center justify-between gap-2 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div>
                        <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.plural')) }}</div>
                        <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.realisationTaches_count ?? 0"></span>
                    </div>
                    <template x-if="item.realisation_taches_url">
                        <a :href="item.realisation_taches_url" class="aui-btn aui-btn-soft aui-btn-xs">
                            <i class="fas fa-tasks"></i>
                            <span>{{ __('Ouvrir') }}</span>
                        </a>
                    </template>
                </div>
            </div>
        </div>

        <div class="aui-modal-footer justify-between">
            <div>
                <button type="button" class="aui-btn aui-btn-danger-soft" x-show="permissionsByItem.delete" @click="deleteCurrent()">
                    <i class="fas fa-trash"></i>
                    <span>{{ __('Core::msg.delete') }}</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="button" class="aui-btn aui-btn-primary" x-show="permissionsByItem.update" @click="editCurrent()">
                    <i class="fas fa-pen-square"></i>
                    <span>{{ __('Core::msg.edit') }}</span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>
@endsection
