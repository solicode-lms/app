{{-- ZONE 3 : VOLET DROIT (FICHES IA DIRECTIVES ASYNCHRONES + GUIDE PERMANENT) --}}
<aside x-show="rightVisible"
       class="flex min-h-0 shrink-0 flex-col border-l"
       :style="{ width: rightWidth + 'px', backgroundColor: 'var(--aui-surface)', borderColor: 'var(--aui-border)' }">
    <div class="flex h-[35px] shrink-0 items-center justify-between border-b px-2 select-none" style="border-color: var(--aui-border);">
        <div class="flex items-center gap-1">
            <button type="button" class="border-b-2 px-2 py-2 text-xs font-semibold"
                    :style="rightTab === 'ai' ? { borderBottomColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)' } : { borderBottomColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="rightTab = 'ai'">
                <span>Fiches IA</span>
                <span x-show="aiAnsweredCount > 0" class="aui-badge aui-badge-info ml-1 text-[9px]" x-text="aiAnsweredCount"></span>
            </button>
            <button type="button" class="border-b-2 px-2 py-2 text-xs font-semibold"
                    :style="rightTab === 'guide' ? { borderBottomColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)' } : { borderBottomColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="rightTab = 'guide'">Guide</button>
        </div>
        <div class="flex items-center gap-1">
            <button type="button" x-show="rightTab === 'ai'" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="refreshFichesIa()" title="Rafraîchir les réponses IA"><i class="fas fa-sync-alt text-[10px]"></i></button>
            <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="rightVisible = false" title="Masquer (Ctrl+Alt+B)">×</button>
        </div>
    </div>

    {{-- ONGLET 3.1 : FICHES IA DIRECTIVES (8e CRUD Gapp Native sans LLM) --}}
    <div x-show="rightTab === 'ai'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-1 border-b px-2.5 py-1.5" style="border-color: var(--aui-border);">
            <div class="flex items-center gap-1">
                <template x-for="st in [{k:'all',l:'Toutes'},{k:'en_attente_ia',l:'Attente'},{k:'repondue',l:'Répondues'},{k:'appliquee',l:'Appliquées'}]" :key="st.k">
                    <button type="button" class="aui-btn aui-btn-xs" :class="aiFilterStatus === st.k ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="aiFilterStatus = st.k" x-text="st.l"></button>
                </template>
            </div>
            <label x-show="currentEntity" class="inline-flex cursor-pointer items-center gap-1 text-[11px]">
                <input type="checkbox" class="aui-checkbox" x-model="aiOnlyCurrentEntity">
                <span x-text="currentEntity?.name"></span>
            </label>
        </div>

        <div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-2.5">
            <template x-if="!filteredFichesIa.length">
                <div class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                    Aucune fiche IA. Notez votre demande ci-dessous pour votre Agent IA (Antigravity).
                </div>
            </template>

            <template x-for="f in filteredFichesIa" :key="'fa-' + f.id">
                <div class="overflow-hidden rounded-md border" style="background-color: var(--aui-bg); border-color: var(--aui-border);">
                    <div class="flex items-start justify-between gap-1.5 border-b px-2.5 py-2" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1">
                                <strong class="font-mono text-[11px]" x-text="f.reference"></strong>
                                <span class="aui-badge aui-badge-brand text-[9px]" x-text="f.entity_name"></span>
                                <span class="aui-badge text-[9px]"
                                      :class="f.statut === 'repondue' ? 'aui-badge-info' : (f.statut === 'appliquee' ? 'aui-badge-success' : 'aui-badge-amber')"
                                      x-text="f.statut === 'repondue' ? 'Réponse reçue' : (f.statut === 'appliquee' ? 'Appliquée' : 'En attente IA')"></span>
                            </div>
                            <div class="mt-0.5 text-[10px]" style="color: var(--aui-text-muted);" x-text="(f.target_key || f.scope) + ' · ' + (f.sent_at || '')"></div>
                        </div>
                        <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-xs shrink-0" :disabled="aiBusyId === f.id" @click="deleteFicheIa(f)" title="Supprimer cette fiche envoyée">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>

                    <div class="space-y-2 p-2.5">
                        <p class="text-xs leading-snug whitespace-pre-wrap" x-text="f.demande_concepteur"></p>

                        <div x-show="f.statut === 'en_attente_ia'" class="flex flex-wrap gap-1">
                            <button type="button" class="aui-btn aui-btn-soft aui-btn-xs" @click="copyAgentInstruction(f)">
                                <i class="fas fa-copy"></i><span>Copier pour Antigravity</span>
                            </button>
                        </div>

                        {{-- Réponse structurée en 6 sections --}}
                        <template x-if="f.parsed_response && !f.parsed_response.parse_error">
                            <div class="space-y-2 border-t pt-2" style="border-color: var(--aui-border);">
                                <div x-show="f.parsed_response.arbitrage" class="rounded border p-2 text-[11px]"
                                     style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                                    <strong>Arbitrage IA :</strong> <span x-text="f.parsed_response.arbitrage"></span>
                                </div>

                                <template x-if="(f.parsed_response.directives_patch?.set?.length || 0) + (f.parsed_response.directives_patch?.unset?.length || 0) > 0">
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between">
                                            <strong class="text-[10px] uppercase" style="color: var(--aui-text-secondary);">Directives proposées</strong>
                                            <button type="button" x-show="f.statut !== 'appliquee'" class="aui-btn aui-btn-primary aui-btn-xs" :disabled="aiBusyId === f.id" @click="applyFicheIa(f)">Appliquer</button>
                                            <span x-show="f.statut === 'appliquee'" class="aui-badge aui-badge-success text-[9px]">✔ Appliquées</span>
                                        </div>
                                        <template x-for="(s, si) in (f.parsed_response.directives_patch?.set || [])" :key="'ps-' + si">
                                            <div class="rounded border px-2 py-1 font-mono text-[10.5px]" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
                                                <span style="color: var(--aui-status-success-text);">+ SET</span>
                                                <span x-text="(s.target_key || s.target ? (s.target_key || s.target) + '.' : '') + s.slug + ' = ' + (typeof s.value === 'object' ? JSON.stringify(s.value) : s.value)"></span>
                                            </div>
                                        </template>
                                        <template x-for="(u, ui) in (f.parsed_response.directives_patch?.unset || [])" :key="'pu-' + ui">
                                            <div class="rounded border px-2 py-1 font-mono text-[10.5px]" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
                                                <span style="color: var(--aui-status-danger-text);">- UNSET</span>
                                                <span x-text="u.slug"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="(f.parsed_response.custom_work || []).length > 0">
                                    <div class="space-y-1">
                                        <strong class="block text-[10px] uppercase" style="color: var(--aui-text-secondary);">Plan Personnalisation CRUD (custom_work)</strong>
                                        <template x-for="(cw, ci) in f.parsed_response.custom_work" :key="'cw-' + ci">
                                            <label class="flex cursor-pointer items-start gap-1.5 rounded border p-1.5 text-[11px]" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
                                                <input type="checkbox" class="aui-checkbox mt-0.5"
                                                       :checked="(f.approvals_map?.[cw.id || ('cw-' + ci)] ?? cw.approved) !== false"
                                                       @change="toggleCustomWorkApproval(f, cw.id || ('cw-' + ci))">
                                                <div class="min-w-0">
                                                    <span class="aui-badge aui-badge-brand text-[9px]" x-text="cw.layer || 'custom'"></span>
                                                    <code class="ml-1 text-[10px]" x-text="cw.path || ''"></code>
                                                    <p class="mt-0.5 text-[10.5px]" style="color: var(--aui-text-muted);" x-text="cw.description || ''"></p>
                                                </div>
                                            </label>
                                        </template>
                                    </div>
                                </template>

                                <div x-show="(f.parsed_response.gapp3_gaps || []).length > 0" class="rounded border p-1.5 text-[10.5px]"
                                     style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);">
                                    <strong>Écarts gapp3 :</strong> <span x-text="(f.parsed_response.gapp3_gaps || []).join(' · ')"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- Compositeur de nouvelle Fiche IA --}}
        <div class="shrink-0 space-y-2 border-t p-2.5" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
            <div class="flex items-center justify-between gap-2">
                <strong class="truncate text-[11px]" x-text="'Nouvelle Fiche · ' + (currentEntity?.name || 'Projet')"></strong>
                <select class="aui-select aui-select-sm w-36" x-model="aiComposerType">
                    <option value="mixte">Mixte (Dir. + Custom)</option>
                    <option value="directives">Directives Gapp</option>
                    <option value="custom_ui">Personnalisation UI</option>
                </select>
            </div>
            <textarea rows="3" class="aui-textarea text-xs" x-model="aiComposerMsg"
                      placeholder="{{ __('Notez vos demandes de directives ou personnalisations CRUD pour Antigravity...') }}"></textarea>
            <div class="flex items-center justify-between">
                <span class="text-[10px]" style="color: var(--aui-text-muted);">Contexte entité auto-joint</span>
                <button type="button" class="aui-btn aui-btn-primary aui-btn-xs" :disabled="aiSubmitting || !aiComposerMsg.trim()" @click="sendFicheIa()">
                    <i class="fas fa-paper-plane"></i><span>Envoyer la fiche</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ONGLET 3.2 : GUIDE PERMANENT --}}
    <div x-show="rightTab === 'guide'" class="min-h-0 flex-1 space-y-3 overflow-y-auto p-3.5">
        <template x-if="focusedDirectiveDef">
            <div class="space-y-3">
                <div class="flex items-start gap-2.5">
                    <svg width="38" height="38" viewBox="0 0 40 40" class="shrink-0" style="color: var(--aui-brand);">
                        <use :href="'#gapp-svg-' + (focusedDirectiveDef.svg_key || 'arch-text')"></use>
                    </svg>
                    <div>
                        <strong class="text-sm" x-text="focusedDirectiveDef.title_fr || focusedDirectiveDef.slug"></strong>
                        <div class="mt-1 flex flex-wrap gap-1">
                            <code class="text-[11px]" style="color: var(--aui-brand-soft-text);" x-text="focusedDirectiveDef.scope + '.' + focusedDirectiveDef.slug"></code>
                            <span class="aui-badge aui-badge-neutral text-[10px]" x-text="focusedDirectiveDef.type"></span>
                            <span class="aui-badge text-[10px]" :class="focusedDirectiveDef.is_implemented ? 'aui-badge-success' : 'aui-badge-amber'"
                                  x-text="focusedDirectiveDef.is_implemented ? 'Implémenté' : 'Non implémenté'"></span>
                        </div>
                    </div>
                </div>
                <p class="text-xs leading-relaxed" x-text="focusedDirectiveDef.description || '—'"></p>
                <div x-show="focusedDirectiveDef.example_value" class="space-y-1.5">
                    <strong class="text-[11px]">Exemple recommandé :</strong>
                    <pre class="vsd-terminal overflow-x-auto rounded p-2 text-[11px]" x-text="focusedDirectiveDef.example_value"></pre>
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-xs w-full justify-center" @click="openAddDirectiveForm(focusedDirectiveDef, focusedDirectiveDef.example_value)">Ajouter avec cet exemple</button>
                </div>
            </div>
        </template>
    </div>
</aside>
