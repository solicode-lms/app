{{-- Modale ActiveUI empilée pour visualiser les questions déjà posées / importées par JSON --}}
<x-ui.modal id="ia-questions-preview" name="ia-questions-preview" title="Questions déjà posées" size="lg" :flush="true">
    <div data-aui-modal-body class="flex-1 space-y-3 overflow-y-auto p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button"
                        class="aui-btn aui-btn-xs"
                        :class="previewFilter === 'all' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                        @click="previewFilter = 'all'">
                    <span x-text="'{{ __('Toutes') }} (' + previewScopeQuestions.length + ')'"></span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-xs"
                        x-show="recentScopeIds.size > 0"
                        :class="previewFilter === 'recent' ? 'aui-btn-success' : 'aui-btn-secondary'"
                        @click="previewFilter = 'recent'">
                    <i class="fas fa-sparkles"></i>
                    <span x-text="'{{ __('Dernier import JSON') }} (' + recentScopeIds.size + ')'"></span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="aui-badge aui-badge-info aui-tabular text-xs"
                      x-text="'Barème total : ' + previewTotalPoints + ' pt(s)'"></span>
                <a x-show="urls.questionsCrudUrl"
                   :href="urls.questionsCrudUrl"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="aui-btn aui-btn-ghost aui-btn-xs">
                    <i class="fas fa-external-link-alt"></i>
                    <span>{{ __('CRUD Questions') }}</span>
                </a>
            </div>
        </div>

        <template x-if="filteredPreviewQuestions.length === 0">
            <div class="rounded-lg border py-8 text-center text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">
                {{ __('Aucune question enregistrée pour cette sélection.') }}
            </div>
        </template>

        <div class="space-y-2.5">
            <template x-for="(q, idx) in filteredPreviewQuestions" :key="'pq-' + (q.id || idx)">
                <div class="rounded-xl border border-l-4 p-3.5"
                     style="border-color: var(--aui-border); border-left-color: var(--aui-brand); background-color: var(--aui-surface);">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="aui-badge aui-badge-neutral aui-tabular text-[10px]" x-text="'#' + (q.ordre || (idx + 1))"></span>
                            <span class="aui-badge aui-badge-info text-[10px]" x-text="q.type_label || 'Choix unique'"></span>
                            <span class="aui-badge aui-badge-brand aui-tabular text-[10px]" x-text="(q.bareme ?? 1) + ' pt'"></span>
                            <template x-if="q.unite_apprentissage_code">
                                <span class="aui-badge aui-badge-neutral text-[10px]" x-text="q.unite_apprentissage_code"></span>
                            </template>
                            <template x-if="isRecentQuestion(q.id)">
                                <span class="aui-badge aui-badge-success text-[10px]">{{ __('Nouvelle (JSON)') }}</span>
                            </template>
                        </div>
                        <span class="aui-badge text-[10px]"
                              :class="q.is_actif === false ? 'aui-badge-warning' : 'aui-badge-success'"
                              x-text="q.is_actif === false ? '{{ __('Inactif') }}' : '{{ __('Actif') }}'"></span>
                    </div>

                    <div class="text-sm font-semibold leading-snug" style="color: var(--aui-text);" x-text="q.enonce || q.question || q.titre || '—'"></div>

                    <div class="mt-2.5 grid grid-cols-1 gap-1.5 sm:grid-cols-2" x-show="(q.proposition_reponses || []).length > 0">
                        <template x-for="(prop, pIdx) in (q.proposition_reponses || [])" :key="'pr-' + (prop.id || pIdx)">
                            <div class="flex items-center gap-2 rounded-lg border px-2.5 py-1.5 text-xs"
                                 :style="prop.is_correcte
                                     ? 'background-color: var(--aui-status-success-soft); border-color: var(--aui-status-success-border); color: var(--aui-status-success-text); font-weight: 600;'
                                     : 'background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);'">
                                <i class="fas shrink-0" :class="prop.is_correcte ? 'fa-check-circle' : 'fa-circle text-[8px] opacity-40'"></i>
                                <span class="min-w-0 flex-1" x-text="prop.libelle"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="aui-modal-footer justify-end">
        <button type="button"
                class="aui-btn aui-btn-secondary"
                @click="$store.activeUi.closeModal('ia-questions-preview')">
            <i class="fas fa-arrow-left"></i>
            <span>{{ __('Retour au Prompt IA') }}</span>
        </button>
    </div>
</x-ui.modal>
