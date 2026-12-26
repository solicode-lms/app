{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'sysColor';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'sysColor',
        'channel' => $channel,
        'titlePrefix' => __('Core::sysColor.singular'),
        'urls' => [
            'show' => route('sysColors.show', ['sysColor' => ':id']),
            'destroy' => route('sysColors.destroy', ['sysColor' => ':id']),
        ],
    ];
@endphp

@section('sysColor-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('Core::sysColor.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('Core::sysColor.name')) }}</span>
                    <span class="aui-badge"
                          :style="{ backgroundColor: item.hex || 'var(--aui-status-neutral)', color: 'var(--aui-text-inverse)' }"
                          x-text="item.name || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('Core::sysColor.hex')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.hex || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('Core::sysColor.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.equipeProjets_count ?? 0"></span>
                </div>

                <template x-if="(relations.equipeProjets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="equipeProjet in relations.equipeProjets_preview" :key="equipeProjet.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="equipeProjet.nom || ('#' + equipeProjet.id)"></strong>
                                        <template x-for="relLabel in (equipeProjet.apprenants || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatRealisationTaches_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatRealisationTaches_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatRealisationTache in relations.etatRealisationTaches_preview" :key="etatRealisationTache.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatRealisationTache.nom || ('#' + etatRealisationTache.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="etatRealisationTache.is_editable_only_by_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="etatRealisationTache.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('Core::sysModel.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.sysModels_count ?? 0"></span>
                </div>

                <template x-if="(relations.sysModels_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('Core::sysModel.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="sysModel in relations.sysModels_preview" :key="sysModel.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="sysModel.name || ('#' + sysModel.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgEvaluateurs::etatEvaluationProjet.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatEvaluationProjets_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatEvaluationProjets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgEvaluateurs::etatEvaluationProjet.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatEvaluationProjet in relations.etatEvaluationProjets_preview" :key="etatEvaluationProjet.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatEvaluationProjet.code || ('#' + etatEvaluationProjet.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::etatRealisationChapitre.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatRealisationChapitres_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatRealisationChapitres_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::etatRealisationChapitre.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatRealisationChapitre in relations.etatRealisationChapitres_preview" :key="etatRealisationChapitre.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatRealisationChapitre.nom || ('#' + etatRealisationChapitre.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="etatRealisationChapitre.is_editable_only_by_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="etatRealisationChapitre.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('Core::sysModule.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.sysModules_count ?? 0"></span>
                </div>

                <template x-if="(relations.sysModules_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('Core::sysModule.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="sysModule in relations.sysModules_preview" :key="sysModule.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="sysModule.name || ('#' + sysModule.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::etatRealisationCompetence.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatRealisationCompetences_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatRealisationCompetences_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::etatRealisationCompetence.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatRealisationCompetence in relations.etatRealisationCompetences_preview" :key="etatRealisationCompetence.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatRealisationCompetence.code || ('#' + etatRealisationCompetence.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::etatRealisationMicroCompetence.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatRealisationMicroCompetences_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatRealisationMicroCompetences_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::etatRealisationMicroCompetence.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatRealisationMicroCompetence in relations.etatRealisationMicroCompetences_preview" :key="etatRealisationMicroCompetence.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatRealisationMicroCompetence.nom || ('#' + etatRealisationMicroCompetence.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="etatRealisationMicroCompetence.is_editable_only_by_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="etatRealisationMicroCompetence.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatsRealisationProjets_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatsRealisationProjets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatsRealisationProjet in relations.etatsRealisationProjets_preview" :key="etatsRealisationProjet.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatsRealisationProjet.code || ('#' + etatsRealisationProjet.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="etatsRealisationProjet.is_editable_by_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="etatsRealisationProjet.is_editable_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::etatRealisationModule.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatRealisationModules_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatRealisationModules_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::etatRealisationModule.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatRealisationModule in relations.etatRealisationModules_preview" :key="etatRealisationModule.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatRealisationModule.code || ('#' + etatRealisationModule.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::etatRealisationUa.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatRealisationUas_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatRealisationUas_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::etatRealisationUa.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatRealisationUa in relations.etatRealisationUas_preview" :key="etatRealisationUa.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatRealisationUa.nom || ('#' + etatRealisationUa.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="etatRealisationUa.is_editable_only_by_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="etatRealisationUa.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::etatRealisationQcm.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.etatRealisationQcms_count ?? 0"></span>
                </div>

                <template x-if="(relations.etatRealisationQcms_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgQcm::etatRealisationQcm.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="etatRealisationQcm in relations.etatRealisationQcms_preview" :key="etatRealisationQcm.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="etatRealisationQcm.titre || ('#' + etatRealisationQcm.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="etatRealisationQcm.is_editable_by_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="etatRealisationQcm.is_editable_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgWidgets::widget.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.widgets_count ?? 0"></span>
                </div>

                <template x-if="(relations.widgets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgWidgets::widget.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="widget in relations.widgets_preview" :key="widget.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="widget.name || ('#' + widget.id)"></strong>
                                        <template x-for="relLabel in (widget.roles || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="widget.is_default_visible ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="widget.is_default_visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::workflowTache.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.workflowTaches_count ?? 0"></span>
                </div>

                <template x-if="(relations.workflowTaches_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationTache::workflowTache.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="workflowTache in relations.workflowTaches_preview" :key="workflowTache.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="workflowTache.code || ('#' + workflowTache.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="workflowTache.is_editable_only_by_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="workflowTache.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
            unset($this->sections['sysColor-show']);
        }, $__env, $__env))();
    }
@endphp
