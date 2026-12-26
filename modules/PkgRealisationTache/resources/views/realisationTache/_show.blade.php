{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'titlePrefix' => __('PkgRealisationTache::realisationTache.singular'),
        'urls' => [
            'show' => route('realisationTaches.show', ['realisationTache' => ':id']),
            'destroy' => route('realisationTaches.destroy', ['realisationTache' => ':id']),
        ],
    ];
@endphp

@section('realisationTache-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgRealisationTache::realisationTache.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Informations générales') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::tache.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.tache_titre || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.travail_a_faire')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.travail_a_faire ? item.travail_a_faire : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Dates de réalisation') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.dateDebut')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.dateDebut || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.dateFin')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.dateFin || '—'"></span>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('État') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}</span>
                    <span class="inline-flex items-center text-sm font-medium"
                          style="color: var(--aui-text);"
                          :style="item.etatRealisationTache_color ? { borderLeft: '3px solid ' + item.etatRealisationTache_color, paddingLeft: '0.5rem' } : {}"
                          x-text="item.etatRealisationTache_nom || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.is_live_coding')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_live_coding ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Remarques') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_formateur')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.remarques_formateur ? item.remarques_formateur : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_apprenant')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.remarques_apprenant ? item.remarques_apprenant : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationTache.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.evaluationRealisationTaches_count ?? 0"></span>
                </div>

                <template x-if="(relations.evaluationRealisationTaches_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgEvaluateurs::evaluationRealisationTache.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="evaluationRealisationTache in relations.evaluationRealisationTaches_preview" :key="evaluationRealisationTache.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="evaluationRealisationTache.id || ('#' + evaluationRealisationTache.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.historiqueRealisationTaches_count ?? 0"></span>
                </div>

                <template x-if="(relations.historiqueRealisationTaches_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="historiqueRealisationTache in relations.historiqueRealisationTaches_preview" :key="historiqueRealisationTache.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="historiqueRealisationTache.id || ('#' + historiqueRealisationTache.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="historiqueRealisationTache.isFeedback ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="historiqueRealisationTache.isFeedback ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationChapitre.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationChapitres_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationChapitres_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::realisationChapitre.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationChapitre in relations.realisationChapitres_preview" :key="realisationChapitre.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationChapitre.id || ('#' + realisationChapitre.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationUaProjets_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationUaProjets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::realisationUaProjet.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationUaProjet in relations.realisationUaProjets_preview" :key="realisationUaProjet.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationUaProjet.id || ('#' + realisationUaProjet.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaPrototype.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationUaPrototypes_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationUaPrototypes_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::realisationUaPrototype.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationUaPrototype in relations.realisationUaPrototypes_preview" :key="realisationUaPrototype.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationUaPrototype.id || ('#' + realisationUaPrototype.id)"></strong>
                                        <template x-for="relLabel in (realisationUaPrototype.reponseQcms || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::liveCoding.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.liveCodings_count ?? 0"></span>
                </div>

                <template x-if="(relations.liveCodings_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationTache::liveCoding.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="liveCoding in relations.liveCodings_preview" :key="liveCoding.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="liveCoding.id || ('#' + liveCoding.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="liveCoding.est_valide ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="liveCoding.est_valide ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::presenceTacheAbsence.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.presenceTacheAbsences_count ?? 0"></span>
                </div>

                <template x-if="(relations.presenceTacheAbsences_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgAbsences::presenceTacheAbsence.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="presenceTacheAbsence in relations.presenceTacheAbsences_preview" :key="presenceTacheAbsence.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="presenceTacheAbsence.id || ('#' + presenceTacheAbsence.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::revisionTache.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.revisionTaches_count ?? 0"></span>
                </div>

                <template x-if="(relations.revisionTaches_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationTache::revisionTache.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="revisionTache in relations.revisionTaches_preview" :key="revisionTache.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="revisionTache.id || ('#' + revisionTache.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="revisionTache.est_valide ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="revisionTache.est_valide ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.suiviAccompagnements_count ?? 0"></span>
                </div>

                <template x-if="(relations.suiviAccompagnements_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="suiviAccompagnement in relations.suiviAccompagnements_preview" :key="suiviAccompagnement.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="suiviAccompagnement.id || ('#' + suiviAccompagnement.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="suiviAccompagnement.est_traite ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="suiviAccompagnement.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </div>

        <div class="aui-modal-footer justify-between">
            <div>
                <button type="button"
                        class="aui-btn aui-btn-danger-soft"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash-alt"></i>
                    <span>{{ __('Core::msg.delete') }}</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-primary"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen"></i>
                    <span>{{ __('Core::msg.edit') }}</span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationTache-show']);
        }, $__env, $__env))();
    }
@endphp
