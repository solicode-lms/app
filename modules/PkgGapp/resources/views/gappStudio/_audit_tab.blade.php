<div class="space-y-3">
    {{-- Barre de synthèse et filtres rapides --}}
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2"
         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button"
                    class="aui-btn aui-btn-xs"
                    :class="auditFilter === 'all' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                    @click="setAuditFilter('all')">
                <i class="fas fa-folder-open"></i>
                <span x-text="'{{ __('Tous') }} (' + totalAuditFiles + ')'"></span>
            </button>
            <button type="button"
                    class="aui-btn aui-btn-xs"
                    :class="auditFilter === 'affichage' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                    @click="setAuditFilter('affichage')">
                <i class="fas fa-palette"></i>
                <span x-text="'Custom View (' + auditCategoryCount('affichage') + ')'"></span>
            </button>
            <button type="button"
                    class="aui-btn aui-btn-xs"
                    :class="auditFilter === 'traitement' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                    @click="setAuditFilter('traitement')">
                <i class="fas fa-cogs"></i>
                <span x-text="'Custom Code (' + auditCategoryCount('traitement') + ')'"></span>
            </button>
            <button type="button"
                    class="aui-btn aui-btn-xs"
                    :class="auditFilter === 'blocked' ? 'aui-btn-warning' : 'aui-btn-secondary'"
                    @click="setAuditFilter('blocked')">
                <i class="fas fa-exclamation-circle"></i>
                <span x-text="'Parent remplacé / Alerte (' + auditBlockedCount + ')'"></span>
            </button>
            <button type="button"
                    class="aui-btn aui-btn-xs"
                    :class="auditFilter === 'validated' ? 'aui-btn-success' : 'aui-btn-secondary'"
                    @click="setAuditFilter('validated')">
                <i class="fas fa-check-circle"></i>
                <span x-text="'{{ __('Validés') }} (' + auditValidatedCount + ')'"></span>
            </button>
            <button type="button"
                    class="aui-btn aui-btn-xs"
                    :class="auditFilter === 'unlocked' ? 'aui-btn-danger' : (auditCategoryCount('unlocked') > 0 ? 'aui-btn-danger-soft' : 'aui-btn-secondary')"
                    @click="setAuditFilter('unlocked')">
                <i class="fas fa-unlock-alt"></i>
                <span x-text="'Lock Base* ouverts (' + auditCategoryCount('unlocked') + ')'"></span>
            </button>
        </div>

        <span class="text-[11px]" style="color: var(--aui-text-muted);">
            <i class="fas fa-eye mr-1"></i>{{ __('Inspection en lecture seule sur disque') }}
        </span>
    </div>

    {{-- État 100 % natif --}}
    <template x-if="totalAuditFiles === 0">
        <div class="rounded-xl border px-4 py-8 text-center"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <i class="fas fa-shield-alt mb-2 text-2xl" style="color: var(--aui-status-success-text);"></i>
            <div class="text-xs font-semibold" style="color: var(--aui-text);">
                {{ __('Modèle 100 % natif Gapp — CRUD généré exécuté à 100 %') }}
            </div>
            <p class="mt-1 text-xs" style="color: var(--aui-text-muted);">
                {{ __('Aucune vue custom, aucun override PHP et tous les verrous Base* sont intacts.') }}
            </p>
        </div>
    </template>

    {{-- Explorateur gauche + Visionneuse droite --}}
    <template x-if="totalAuditFiles > 0">
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-12">
            {{-- Panneau gauche : Explorateur des fichiers custom --}}
            <div class="flex flex-col overflow-hidden rounded-xl border lg:col-span-4"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                <div class="flex items-center justify-between border-b px-3 py-2 text-xs font-semibold"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);">
                    <span class="flex items-center gap-1.5">
                        <i class="fas fa-sitemap" style="color: var(--aui-brand);"></i>
                        <span>{{ __('Explorateur View / Code / Verrous') }}</span>
                    </span>
                    <span class="aui-badge aui-badge-neutral aui-tabular text-[10px]" x-text="visibleAuditFilesCount"></span>
                </div>

                <div class="max-h-[60vh] divide-y overflow-y-auto" style="border-color: var(--aui-border);">
                    <template x-if="auditFileGroups.length === 0">
                        <div class="px-3 py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                            {{ __('Aucun fichier dans cette catégorie.') }}
                        </div>
                    </template>

                    <template x-for="group in auditFileGroups" :key="group.key">
                        <div class="py-1.5">
                            <div class="flex items-center justify-between px-3 py-1 text-[11px] font-semibold uppercase tracking-wide"
                                 :style="{ color: group.color }">
                                <span class="flex items-center gap-1.5">
                                    <i class="fas" :class="group.icon"></i>
                                    <span x-text="group.label"></span>
                                </span>
                                <span class="aui-tabular opacity-75" x-text="group.files.length"></span>
                            </div>

                            <div class="mt-0.5 space-y-0.5 px-1.5">
                                <template x-for="file in group.files" :key="file.path">
                                    <button type="button"
                                            class="flex w-full items-start justify-between gap-2 rounded-lg border-l-2 px-2.5 py-2 text-left transition-colors"
                                            :style="selectedAuditPath === file.path
                                                ? { backgroundColor: 'var(--aui-brand-soft)', borderLeftColor: 'var(--aui-brand)' }
                                                : { borderLeftColor: 'transparent' }"
                                            :class="selectedAuditPath === file.path ? 'font-semibold' : 'hover:bg-[var(--aui-surface-hover)]'"
                                            @click="selectAuditFile(file.path)"
                                            :title="file.summaryFr">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 text-xs" style="color: var(--aui-text);">
                                                <i class="fas shrink-0 text-[11px]"
                                                   :class="file.lang === 'Blade' ? 'fa-code' : 'fa-file-code'"
                                                   :style="{ color: group.color }"></i>
                                                <span class="truncate" x-text="file.basename"></span>
                                            </div>
                                            <div class="mt-0.5 truncate pl-4 font-mono text-[10px]" style="color: var(--aui-text-muted);" x-text="file.dir"></div>
                                        </div>
                                        <div class="flex shrink-0 flex-col items-end gap-1">
                                            <span class="aui-badge text-[10px]"
                                                  :class="auditBadgeClass(file.executionStatus)"
                                                  x-text="file.badgeLabel"></span>
                                            <template x-if="file.validated">
                                                <span class="aui-badge aui-badge-success text-[10px]"
                                                      :title="[file.validationDate, file.validationReason].filter(Boolean).join(' · ') || '{{ __('Validé Concepteur') }}'">
                                                    <i class="fas fa-check-circle mr-0.5"></i>
                                                    <span>{{ __('Validé') }}</span>
                                                </span>
                                            </template>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Panneau droit : Visionneuse de code --}}
            <div class="flex min-w-0 flex-col overflow-hidden rounded-xl border lg:col-span-8"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                {{-- En-tête du fichier sélectionné --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3 py-2"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="min-w-0 flex-1">
                        <template x-if="auditFileData">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <code class="truncate text-xs font-semibold" style="color: var(--aui-text);" x-text="auditFileData.full_relative_path"></code>
                                    <span class="aui-badge text-[10px]"
                                          :class="auditFileData.is_unlocked_base ? 'aui-badge-danger' : (auditFileData.category === 'affichage' ? 'aui-badge-brand' : 'aui-badge-info')"
                                          x-text="auditFileData.is_unlocked_base ? 'Lock Base* retiré' : (auditFileData.category === 'affichage' ? 'Custom View' : 'Custom Code')"></span>
                                    <template x-if="auditFileData.audit_meta?.badge_label">
                                        <span class="aui-badge text-[10px]"
                                              :class="auditBadgeClass(auditFileData.audit_meta.execution_status)"
                                              x-text="auditFileData.audit_meta.badge_label"></span>
                                    </template>
                                    <template x-if="auditFileData.is_custom_validated">
                                        <span class="aui-badge aui-badge-success text-[10px]">
                                            <i class="fas fa-check-circle mr-1"></i>
                                            <span>{{ __('Validé Concepteur') }}</span>
                                        </span>
                                    </template>
                                    <span class="aui-badge aui-badge-neutral aui-tabular text-[10px]" x-text="auditFileData.lines_count + ' lig.'"></span>
                                    <span class="aui-badge aui-badge-neutral aui-tabular text-[10px]" x-text="formatBytes(auditFileData.size_bytes)"></span>
                                </div>

                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px]"
                                     style="color: var(--aui-status-success-text);"
                                     x-show="auditFileData.is_custom_validated && (auditFileData.validation_date || auditFileData.validation_reason)">
                                    <i class="fas fa-check-circle"></i>
                                    <span x-show="auditFileData.validation_date" x-text="auditFileData.validation_date"></span>
                                    <span x-show="auditFileData.validation_date && auditFileData.validation_reason">·</span>
                                    <span x-show="auditFileData.validation_reason" x-text="auditFileData.validation_reason"></span>
                                </div>

                                <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);" x-show="auditFileData.updated_at">
                                    <span>{{ __('Modifié le') }} </span>
                                    <span x-text="auditFileData.updated_at"></span>
                                    <span x-show="auditFileData.truncated" class="ml-2 font-semibold" style="color: var(--aui-status-warning-text);">
                                        · {{ __('Aperçu tronqué à 512 Ko') }}
                                    </span>
                                </div>
                            </div>
                        </template>
                        <template x-if="!auditFileData">
                            <span class="text-xs font-medium" style="color: var(--aui-text-muted);">
                                {{ __('Sélectionnez un fichier à gauche pour afficher son code') }}
                            </span>
                        </template>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5" x-show="selectedAuditPath">
                        <button type="button"
                                class="aui-btn aui-btn-xs"
                                :class="auditWrapLines ? 'aui-btn-soft' : 'aui-btn-secondary'"
                                @click="auditWrapLines = !auditWrapLines"
                                title="{{ __('Activer/désactiver le retour à la ligne') }}">
                            <i class="fas fa-align-left"></i>
                            <span class="hidden sm:inline">{{ __('Wrap') }}</span>
                        </button>
                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                @click="selectAuditFile(selectedAuditPath, true)"
                                :disabled="auditFileLoading"
                                title="{{ __('Relire depuis le disque') }}">
                            <i class="fas fa-sync-alt" :class="{ 'fa-spin': auditFileLoading }"></i>
                            <span class="hidden sm:inline">{{ __('Recharger') }}</span>
                        </button>
                        <button type="button"
                                class="aui-btn aui-btn-primary aui-btn-xs"
                                @click="copyAuditFile()"
                                :disabled="!auditFileData || auditFileLoading">
                            <i class="fas fa-copy"></i>
                            <span>{{ __('Copier') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Encart Impact Exécution CRUD (Gapp parent / méthodes / orphelin) --}}
                <template x-if="auditFileData && auditFileData.audit_meta">
                    <div class="border-b px-3 py-2 text-xs"
                         :style="{
                             borderColor: 'var(--aui-border)',
                             backgroundColor: auditFileData.audit_meta.execution_status === 'executed_with_parent'
                                 ? 'var(--aui-status-success-bg)'
                                 : (auditFileData.audit_meta.execution_status === 'unlocked_base'
                                     ? 'var(--aui-status-danger-bg)'
                                     : (auditFileData.audit_meta.execution_status === 'orphan_not_executed'
                                         ? 'var(--aui-surface-subtle)'
                                         : 'var(--aui-status-warning-bg)')),
                             color: 'var(--aui-text)'
                         }">
                        <div class="flex flex-wrap items-center gap-2 font-semibold">
                            <i class="fas"
                               :class="auditFileData.audit_meta.gapp_changes_executed === true
                                   ? 'fa-play-circle'
                                   : (auditFileData.audit_meta.execution_status === 'orphan_not_executed' ? 'fa-eye-slash' : 'fa-exclamation-triangle')"></i>
                            <span>{{ __('Impact Exécution CRUD :') }}</span>
                            <span class="font-normal" x-text="auditFileData.audit_meta.summary_fr"></span>
                        </div>

                        <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px]" style="color: var(--aui-text-muted);">
                            <template x-if="auditFileData.audit_meta.details?.extends">
                                <span>@@extends : <code x-text="auditFileData.audit_meta.details.extends"></code></span>
                            </template>
                            <template x-if="(auditFileData.audit_meta.details?.replaced_root_sections || []).length > 0">
                                <span>Sections écrasées sans @@parent : <code x-text="auditFileData.audit_meta.details.replaced_root_sections.join(', ')"></code></span>
                            </template>
                            <template x-if="(auditFileData.audit_meta.details?.extended_base_methods || []).length > 0">
                                <span>Méthodes Base* avec parent:: : <code x-text="auditFileData.audit_meta.details.extended_base_methods.join(', ')"></code></span>
                            </template>
                            <template x-if="(auditFileData.audit_meta.details?.replaced_base_methods || []).length > 0">
                                <span>Méthodes Base* remplacées sans parent:: : <code x-text="auditFileData.audit_meta.details.replaced_base_methods.join(', ')"></code></span>
                            </template>
                            <template x-if="(auditFileData.audit_meta.details?.added_methods || []).length > 0">
                                <span>Méthodes/hooks ajoutés : <code x-text="auditFileData.audit_meta.details.added_methods.join(', ')"></code></span>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Corps visionneuse --}}
                <div class="relative min-h-[260px] max-h-[60vh] overflow-auto gapp-audit-code-panel"
                     :class="{ 'is-wrapped': auditWrapLines }">
                    <template x-if="auditFileLoading">
                        <div class="flex items-center justify-center gap-2 py-12 text-xs text-slate-300">
                            <span class="aui-spinner"></span>
                            <span>{{ __('Chargement du fichier...') }}</span>
                        </div>
                    </template>

                    <template x-if="!auditFileLoading && auditFileError">
                        <div class="p-4 text-xs text-rose-300">
                            <i class="fas fa-exclamation-triangle mr-1.5"></i>
                            <span x-text="auditFileError"></span>
                        </div>
                    </template>

                    <template x-if="!auditFileLoading && !auditFileError && auditFileData">
                        <div class="py-2">
                            <template x-for="line in highlightedAuditLines" :key="'ln-' + line.num">
                                <div class="gapp-audit-code-line">
                                    <span class="gapp-audit-line-num aui-tabular" x-text="line.num"></span>
                                    <span class="gapp-audit-line-text" x-html="line.html"></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!auditFileLoading && !auditFileError && !auditFileData">
                        <div class="flex flex-col items-center justify-center py-12 text-xs text-slate-400">
                            <i class="fas fa-file-code mb-2 text-2xl opacity-60"></i>
                            <span>{{ __('Cliquez sur un fichier custom à gauche pour inspecter son code.') }}</span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>
