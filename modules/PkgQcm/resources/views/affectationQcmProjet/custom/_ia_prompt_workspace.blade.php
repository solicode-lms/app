<div class="space-y-4">
    {{-- En-tête de synthèse dans le workflow --}}
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5"
         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="aui-badge aui-badge-brand">
                <i class="fas fa-robot mr-1"></i>
                <span>{{ __('Assistant IA · QCM JSON') }}</span>
            </span>
            <strong class="text-sm font-semibold" style="color: var(--aui-text);" x-text="affectation?.qcm_titre || 'QCM'"></strong>
            <span class="text-xs" style="color: var(--aui-text-muted);" x-show="affectation?.affectation_label" x-text="'· ' + affectation?.affectation_label"></span>
        </div>

        <button type="button"
                class="aui-btn aui-btn-soft aui-btn-sm"
                x-show="totalQuestions > 0"
                @click="openPreview('all', 'all')">
            <i class="fas fa-eye"></i>
            <span x-text="'{{ __('Voir toutes les questions') }} (' + totalQuestions + ')'"></span>
        </button>
    </div>

    {{-- Panneau de configuration global --}}
    <div class="aui-card border-t-2" style="border-top-color: var(--aui-brand);">
        <div class="aui-card-body py-3">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="aui-label">
                        <i class="fas fa-list-ol mr-1"></i> {{ __('Nb. questions') }}
                    </label>
                    <input type="number"
                           min="1"
                           max="100"
                           x-model.number="params.count"
                           @input="saveParams()"
                           class="aui-input aui-input-sm aui-tabular text-center font-semibold">
                </div>

                <div>
                    <label class="aui-label">
                        <i class="fas fa-language mr-1"></i> {{ __('Langue') }}
                    </label>
                    <select x-model="params.lang" @change="saveParams()" class="aui-select aui-select-sm">
                        <option value="Français">Français</option>
                        <option value="Anglais">Anglais</option>
                        <option value="Arabe">Arabe</option>
                    </select>
                </div>

                <div>
                    <label class="aui-label">
                        <i class="fas fa-graduation-cap mr-1"></i> {{ __('Niveau de langue') }}
                    </label>
                    <select x-model="params.level" @change="saveParams()" class="aui-select aui-select-sm">
                        <option value="Débutant (A1/A2)">Débutant (A1/A2)</option>
                        <option value="Intermédiaire (B1/B2)">Intermédiaire (B1/B2)</option>
                        <option value="Avancé (C1/C2)">Avancé (C1/C2)</option>
                    </select>
                </div>

                <div>
                    <label class="aui-label">
                        <i class="fas fa-comment-dots mr-1"></i> {{ __('Ton / Style') }}
                    </label>
                    <select x-model="params.tone" @change="saveParams()" class="aui-select aui-select-sm">
                        <option value="Pédagogique et professionnel">Pédagogique</option>
                        <option value="Académique et strict">Académique strict</option>
                        <option value="Ludique et encourageant">Ludique &amp; Encourageant</option>
                    </select>
                </div>

                <div>
                    <label class="aui-label">
                        <i class="fas fa-brain mr-1"></i> {{ __('Difficulté technique') }}
                    </label>
                    <select x-model="params.diff" @change="saveParams()" class="aui-select aui-select-sm">
                        <option value="Normal (Équilibré)">Normal (Équilibré)</option>
                        <option value="Facile (Concepts de base)">Facile (Bases)</option>
                        <option value="Difficile (Détails et pièges)">Difficile (Pièges)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Accordéon des Unités d'Apprentissage --}}
    <template x-if="uas.length === 0">
        <div class="rounded-lg border px-4 py-3 text-sm"
             style="background-color: var(--aui-status-warning-soft); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            {{ __("Aucune Unité d'Apprentissage n'a été trouvée pour le projet rattaché à ce QCM.") }}
        </div>
    </template>

    <div class="space-y-3" x-show="uas.length > 0">
        <template x-for="ua in uas" :key="'ua-' + ua.id">
            <div class="aui-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5"
                     style="background-color: var(--aui-surface-subtle);">
                    <button type="button"
                            class="flex min-w-0 flex-1 items-center gap-2.5 text-left"
                            @click="openUaId = (openUaId === ua.id ? null : ua.id)">
                        <i class="fas fa-book shrink-0" style="color: var(--aui-brand);"></i>
                        <span class="truncate text-sm font-semibold" style="color: var(--aui-text);"
                              x-text="(ua.code ? ua.code + ' — ' : '') + (ua.nom || 'Inconnue')"></span>
                    </button>

                    <div class="flex shrink-0 items-center gap-2">
                        <button type="button"
                                class="aui-badge aui-tabular cursor-pointer"
                                :class="(counts[ua.id] || 0) > 0 ? 'aui-badge-success' : 'aui-badge-neutral'"
                                @click.stop="(counts[ua.id] || 0) > 0 ? openPreview(ua.id, 'all') : (openUaId = ua.id)"
                                :title="(counts[ua.id] || 0) > 0 ? '{{ __('Voir les questions déjà posées dans une modale') }}' : '{{ __('Aucune question pour cette UA') }}'">
                            <i class="fas fa-question-circle mr-1"></i>
                            <span x-text="(counts[ua.id] ?? 0) + ' question(s)'"></span>
                        </button>
                        <button type="button"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                @click="openUaId = (openUaId === ua.id ? null : ua.id)">
                            <i class="fas text-xs" :class="openUaId === ua.id ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                        </button>
                    </div>
                </div>

                <div x-show="openUaId === ua.id" x-cloak class="aui-card-body space-y-4 border-t" style="border-color: var(--aui-border);">
                    {{-- Contexte des chapitres --}}
                    <div class="rounded-lg border-l-4 border p-3 text-xs"
                         style="border-color: var(--aui-border); border-left-color: var(--aui-brand); background-color: var(--aui-surface-subtle);">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold" style="color: var(--aui-text);">
                                <i class="fas fa-info-circle mr-1" style="color: var(--aui-brand);"></i>
                                {{ __("Chapitres de l'Unité") }}
                            </span>
                            <button type="button"
                                    x-show="(counts[ua.id] || 0) > 0"
                                    @click="openPreview(ua.id, 'all')"
                                    class="aui-btn aui-btn-soft aui-btn-xs">
                                <i class="fas fa-eye"></i>
                                <span x-text="'{{ __('Voir les questions') }} (' + (counts[ua.id] || 0) + ')'"></span>
                            </button>
                        </div>

                        <template x-if="(ua.chapitres || []).length === 0">
                            <div style="color: var(--aui-text-muted);">{{ __('Aucun chapitre rattaché.') }}</div>
                        </template>

                        <ul class="space-y-1" style="color: var(--aui-text-secondary);" x-show="(ua.chapitres || []).length > 0">
                            <template x-for="(chapitre, cIdx) in (ua.chapitres || [])" :key="'ch-' + ua.id + '-' + cIdx">
                                <li class="flex flex-wrap items-center gap-1.5">
                                    <i class="fas fa-angle-right text-[10px]" style="color: var(--aui-text-muted);"></i>
                                    <strong style="color: var(--aui-text);" x-text="chapitre.nom"></strong>
                                    <span x-text="': ' + (chapitre.description || 'Aucune description')"></span>
                                    <template x-if="chapitre.lien">
                                        <a :href="chapitre.lien" target="_blank" rel="noopener noreferrer" class="aui-badge aui-badge-info">
                                            <i class="fas fa-external-link-alt mr-1"></i>
                                            <span>Tuto</span>
                                        </a>
                                    </template>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        {{-- Étape 1 : Prompt --}}
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-xs font-bold uppercase tracking-wide" style="color: var(--aui-brand);">
                                    <i class="fas fa-copy mr-1"></i> {{ __('1. Copier le Prompt') }}
                                </h3>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="openIA('chatgpt', ua.id)" class="aui-btn aui-btn-secondary aui-btn-xs">ChatGPT</button>
                                    <button type="button" @click="openIA('claude', ua.id)" class="aui-btn aui-btn-secondary aui-btn-xs">Claude</button>
                                    <button type="button" @click="openIA('gemini', ua.id)" class="aui-btn aui-btn-secondary aui-btn-xs">Gemini</button>
                                </div>
                            </div>

                            <textarea readonly
                                      :value="buildPrompt(ua.id)"
                                      rows="8"
                                      class="aui-textarea font-mono text-xs"></textarea>

                            <button type="button"
                                    @click="copyPrompt(ua.id)"
                                    class="aui-btn aui-btn-soft w-full justify-center">
                                <i class="fas fa-copy"></i>
                                <span>{{ __('Copier le prompt') }}</span>
                            </button>
                        </div>

                        {{-- Étape 2 : Import JSON --}}
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-xs font-bold uppercase tracking-wide" style="color: var(--aui-status-success-text);">
                                    <i class="fas fa-file-import mr-1"></i> {{ __('2. Importer les Questions (JSON)') }}
                                </h3>
                                <button type="button"
                                        @click="formatJsonPayload(ua.id)"
                                        class="aui-btn aui-btn-secondary aui-btn-xs">
                                    <i class="fas fa-code"></i>
                                    <span>{{ __('Formater JSON') }}</span>
                                </button>
                            </div>

                            <textarea rows="8"
                                      x-model="jsonPayloads[ua.id]"
                                      @paste="setTimeout(() => formatJsonPayload(ua.id), 30)"
                                      :class="{ 'aui-input-error': !jsonStatus(ua.id).empty && !jsonStatus(ua.id).valid }"
                                      class="aui-textarea font-mono text-xs"
                                      :placeholder="'[{\"question\":\"...\",\"reponses\":[\"A\",\"B\",\"C\",\"D\"],\"bonneReponse\":1,\"points\":1,\"unite_apprentissage_code\":\"' + (ua.code || '') + '\"}]'"></textarea>

                            <div class="text-xs" x-show="!jsonStatus(ua.id).empty">
                                <span class="inline-flex items-center gap-1 font-medium" style="color: var(--aui-status-success-text);" x-show="jsonStatus(ua.id).valid">
                                    <i class="fas fa-check-circle"></i>
                                    <span x-text="jsonStatus(ua.id).message"></span>
                                </span>
                                <span class="inline-flex items-center gap-1 font-medium" style="color: var(--aui-status-danger-text);" x-show="!jsonStatus(ua.id).valid">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span x-text="jsonStatus(ua.id).message"></span>
                                </span>
                            </div>

                            <template x-if="feedbacks[ua.id]">
                                <div class="rounded-lg border px-3 py-2 text-xs"
                                     :style="feedbacks[ua.id].ok
                                         ? 'background-color: var(--aui-status-success-soft); border-color: var(--aui-status-success-border); color: var(--aui-status-success-text);'
                                         : 'background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);'"
                                     x-text="feedbacks[ua.id].message"></div>
                            </template>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button"
                                        @click="submitJson(ua.id)"
                                        :disabled="submittingId === ua.id || !jsonStatus(ua.id).valid"
                                        class="aui-btn aui-btn-primary flex-1 justify-center">
                                    <i class="fas" :class="submittingId === ua.id ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                    <span x-text="submittingId === ua.id ? 'Traitement...' : 'Enregistrer les Questions'"></span>
                                </button>

                                <button type="button"
                                        x-show="(counts[ua.id] || 0) > 0"
                                        x-cloak
                                        @click="openPreview(ua.id, (recentInsertedIds[ua.id] || []).length > 0 ? 'recent' : 'all')"
                                        class="aui-btn aui-btn-soft">
                                    <i class="fas fa-eye"></i>
                                    <span x-text="'{{ __('Voir les questions') }} (' + (counts[ua.id] || 0) + ')'"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
