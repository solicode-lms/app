{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'apprenant';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'apprenant',
        'channel' => $channel,
        'titlePrefix' => __('PkgApprenants::apprenant.singular'),
        'urls' => [
            'show' => route('apprenants.show', ['apprenant' => ':id']),
            'destroy' => route('apprenants.destroy', ['apprenant' => ':id']),
        ],
    ];
@endphp

@section('apprenant-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgApprenants::apprenant.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-user"></i>
                <span>{{ __('État Civil') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.nom')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.nom || '—'"></strong>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.nom_arab')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.nom_arab || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.prenom')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.prenom || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.prenom_arab')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.prenom_arab || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.cin')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.cin || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.date_naissance')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_naissance || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.sexe')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.sexe || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::nationalite.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.nationalite_code || '—'"></span>
                </div>


                <div class="md:col-span-3 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.lieu_naissance')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.lieu_naissance || '—'"></span>
                </div>


                <div class="md:col-span-9 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::niveauxScolaire.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.niveauxScolaire_code || '—'"></span>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-address-book"></i>
                <span>{{ __('Informations de Contact') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.tele_num')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.tele_num || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.user_name || '—'"></span>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-graduation-cap"></i>
                <span>{{ __('Informations Académiques') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.matricule')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.matricule || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::groupe.plural')) }}</span>
                    <template x-if="(item.groupes_items || []).length === 0">
                        <span class="text-sm" style="color: var(--aui-text-muted);">—</span>
                    </template>
                    <div class="flex flex-wrap gap-1.5" x-show="(item.groupes_items || []).length > 0">
                        <template x-for="relItem in (item.groupes_items || [])" :key="relItem.id">
                            <span class="aui-badge aui-badge-brand" x-text="relItem.code"></span>
                        </template>
                    </div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.date_inscription')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_inscription || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.actif')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.actif ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.diplome')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.diplome || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.adresse')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.adresse ? item.adresse : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }}</span>
                    <template x-if="(item.equipeProjets_items || []).length === 0">
                        <span class="text-sm" style="color: var(--aui-text-muted);">—</span>
                    </template>
                    <div class="flex flex-wrap gap-1.5" x-show="(item.equipeProjets_items || []).length > 0">
                        <template x-for="relItem in (item.equipeProjets_items || [])" :key="relItem.id">
                            <span class="aui-badge aui-badge-brand" x-text="relItem.nom"></span>
                        </template>
                    </div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::sousGroupe.plural')) }}</span>
                    <template x-if="(item.sousGroupes_items || []).length === 0">
                        <span class="text-sm" style="color: var(--aui-text-muted);">—</span>
                    </template>
                    <div class="flex flex-wrap gap-1.5" x-show="(item.sousGroupes_items || []).length > 0">
                        <template x-for="relItem in (item.sousGroupes_items || [])" :key="relItem.id">
                            <span class="aui-badge aui-badge-brand" x-text="relItem.nom"></span>
                        </template>
                    </div>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationProjets_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationProjets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationProjets::realisationProjet.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationProjet in relations.realisationProjets_preview" :key="realisationProjet.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationProjet.id || ('#' + realisationProjet.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="realisationProjet.cache_est_valide_prototype_premier_essai ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="realisationProjet.cache_est_valide_prototype_premier_essai ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationCompetence.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationCompetences_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationCompetences_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::realisationCompetence.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationCompetence in relations.realisationCompetences_preview" :key="realisationCompetence.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationCompetence.id || ('#' + realisationCompetence.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationMicroCompetences_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationMicroCompetences_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationMicroCompetence in relations.realisationMicroCompetences_preview" :key="realisationMicroCompetence.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationMicroCompetence.id || ('#' + realisationMicroCompetence.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::presence.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.presences_count ?? 0"></span>
                </div>

                <template x-if="(relations.presences_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgAbsences::presence.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="presence in relations.presences_preview" :key="presence.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="presence.id || ('#' + presence.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="presence.est_present ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="presence.est_present ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationModule.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationModules_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationModules_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::realisationModule.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationModule in relations.realisationModules_preview" :key="realisationModule.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationModule.id || ('#' + realisationModule.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::realisationQcm.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationQcms_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationQcms_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgQcm::realisationQcm.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationQcm in relations.realisationQcms_preview" :key="realisationQcm.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationQcm.id || ('#' + realisationQcm.id)"></strong>
                                    </div>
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
            unset($this->sections['apprenant-show']);
        }, $__env, $__env))();
    }
@endphp
