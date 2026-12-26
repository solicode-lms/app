@if(auth()->user()?->can('import-apprenant') || auth()->user()?->hasRole('root'))
    @php
        $konosysModalId = ($modalIdPrefix ?? 'apprenant') . '-import-konosys-modal';
    @endphp

    <div class="aui-crud-subbar-label">
        <i class="fas fa-file-import text-[11px]"></i>
        <span>{{ __('Synchronisation Konosys') }}</span>
    </div>

    <div class="aui-crud-subbar-group"
         x-data="{
             uploading: false,
             errorMsg: '',
             fileName: '',
             openModal() {
                 this.errorMsg = '';
                 this.fileName = '';
                 if (this.$refs.fileInput) {
                     this.$refs.fileInput.value = '';
                 }
                 this.$store.activeUi.openModal(@js($konosysModalId));
             },
             closeModal() {
                 if (this.uploading) return;
                 this.$store.activeUi.closeModal(@js($konosysModalId));
             },
             async submitImport() {
                 const file = this.$refs.fileInput?.files?.[0];
                 if (!file) {
                     this.errorMsg = @js(__('Veuillez sélectionner un fichier Excel ou CSV Konosys.'));
                     return;
                 }
                 this.uploading = true;
                 this.errorMsg = '';
                 const formData = new FormData();
                 formData.append('file', file);
                 const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                 try {
                     const res = await fetch(@js(route('apprenants.importKonosys')), {
                         method: 'POST',
                         headers: {
                             'Accept': 'application/json',
                             'X-Requested-With': 'XMLHttpRequest',
                             'X-CSRF-TOKEN': csrf,
                         },
                         body: formData,
                     });
                     const data = await res.json().catch(() => ({}));
                     if (!res.ok || data.success === false) {
                         this.errorMsg = data.message || data.errors?.file?.[0] || @js(__('Erreur lors de l’importation Konosys.'));
                         return;
                     }
                     this.$store.activeUi.closeModal(@js($konosysModalId));
                     this.$store.activeUi.notify({
                         type: 'success',
                         message: data.message || @js(__('Importation Konosys terminée avec succès.')),
                     });
                     window.dispatchEvent(new CustomEvent('gapp:saved', {
                         detail: {
                             entity: 'apprenant',
                             channel: @js($channel ?? 'apprenant'),
                             mode: 'import-konosys',
                         },
                     }));
                 } catch (err) {
                     this.errorMsg = err?.message || @js(__('Erreur réseau lors de l’importation.'));
                 } finally {
                     this.uploading = false;
                 }
             }
         }">
        <button type="button"
                @click="openModal()"
                class="aui-btn aui-btn-soft aui-btn-sm"
                title="{{ __('Importer ou mettre à jour les apprenants depuis un export Excel/CSV Konosys') }}">
            <i class="fas fa-file-excel"></i>
            <span>{{ __('Importer depuis Konosys') }}</span>
        </button>

        <x-ui.modal :name="$konosysModalId"
                    :id="$konosysModalId"
                    :title="__('Importer les apprenants depuis Konosys')"
                    size="md">
            <form @submit.prevent="submitImport()" class="space-y-4">
                <p class="text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                    {{ __('Sélectionnez un fichier Excel (.xlsx, .xls) ou CSV exporté depuis Konosys. Les filières, groupes, niveaux scolaires, nationalités, comptes utilisateurs et profils apprenants seront automatiquement créés ou mis à jour.') }}
                </p>

                <div class="space-y-1.5">
                    <label for="{{ $konosysModalId }}-file" class="aui-label">
                        {{ __('Fichier Konosys (.xlsx, .xls, .csv)') }} <span style="color: var(--aui-danger);">*</span>
                    </label>
                    <input id="{{ $konosysModalId }}-file"
                           x-ref="fileInput"
                           type="file"
                           accept=".xlsx,.xls,.csv"
                           @change="fileName = $event.target.files?.[0]?.name || ''; errorMsg = ''"
                           class="aui-input py-2"
                           :disabled="uploading"
                           required>
                    <p x-show="fileName" class="text-xs" style="color: var(--aui-text-muted);">
                        <i class="fas fa-paperclip mr-1"></i>
                        <span x-text="fileName"></span>
                    </p>
                </div>

                <div x-show="errorMsg" x-cloak class="aui-alert aui-alert-danger text-sm">
                    <i class="fas fa-exclamation-circle"></i>
                    <span x-text="errorMsg"></span>
                </div>

                <div class="flex items-center justify-end gap-2 border-t pt-4" style="border-color: var(--aui-border);">
                    <button type="button"
                            @click="closeModal()"
                            class="aui-btn aui-btn-secondary aui-btn-sm"
                            :disabled="uploading">
                        {{ __('Core::msg.cancel') }}
                    </button>
                    <button type="submit"
                            class="aui-btn aui-btn-primary aui-btn-sm"
                            :disabled="uploading">
                        <span x-show="uploading" class="aui-spinner mr-1"></span>
                        <i x-show="!uploading" class="fas fa-upload text-xs"></i>
                        <span x-text="uploading ? @js(__('Importation en cours...')) : @js(__('Lancer l’importation'))"></span>
                    </button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endif

@if(auth()->user()?->can('create-apprenant') || auth()->user()?->can('edit-apprenant') || auth()->user()?->hasRole('root'))
    @php
        $reinscriptionModalId = ($modalIdPrefix ?? 'apprenant') . '-reinscription-modal';
        $groupeOptions = ($groupes ?? collect())->map(static function ($g) {
            return [
                'value' => (string) $g->id,
                'label' => (string) ($g->code . ($g->nom ? ' — ' . $g->nom : '')),
            ];
        })->values()->all();
    @endphp

    <div class="aui-crud-subbar-group"
         x-data="{
             loadingCandidates: false,
             submitting: false,
             errorMsg: '',
             searchQuery: '',
             groupeId: '',
             reactiver: true,
             candidates: [],
             selectedIds: [],
             activeAnneeLabel: '',
             searchTimer: null,
             openModal() {
                 this.errorMsg = '';
                 this.selectedIds = [];
                 this.$store.activeUi.openModal(@js($reinscriptionModalId));
                 this.loadCandidates();
             },
             closeModal() {
                 if (this.submitting) return;
                 this.$store.activeUi.closeModal(@js($reinscriptionModalId));
             },
             scheduleSearch() {
                 clearTimeout(this.searchTimer);
                 this.searchTimer = setTimeout(() => this.loadCandidates(), 250);
             },
             async loadCandidates() {
                 this.loadingCandidates = true;
                 this.errorMsg = '';
                 try {
                     const params = new URLSearchParams();
                     if (this.searchQuery.trim() !== '') {
                         params.set('q', this.searchQuery.trim());
                     }
                     if (this.groupeId) {
                         params.set('groupe_id', this.groupeId);
                     }
                     const url = @js(route('apprenants.reinscription.candidats')) + (params.toString() ? '?' + params.toString() : '');
                     const res = await fetch(url, {
                         headers: {
                             'Accept': 'application/json',
                             'X-Requested-With': 'XMLHttpRequest',
                         },
                     });
                     const data = await res.json().catch(() => ({}));
                     if (!res.ok || data.success === false) {
                         this.errorMsg = data.message || @js(__('Impossible de charger les apprenants existants.'));
                         return;
                     }
                     this.candidates = Array.isArray(data.candidats) ? data.candidats : [];
                     this.activeAnneeLabel = data.active_annee || '';
                 } catch (err) {
                     this.errorMsg = err?.message || @js(__('Erreur réseau lors du chargement des candidats.'));
                 } finally {
                     this.loadingCandidates = false;
                 }
             },
             toggleCandidate(id) {
                 const numericId = Number(id);
                 if (this.selectedIds.includes(numericId)) {
                     this.selectedIds = this.selectedIds.filter((item) => item !== numericId);
                 } else {
                     this.selectedIds = [...this.selectedIds, numericId];
                 }
             },
             toggleAllVisible() {
                 const visibleIds = this.candidates.map((c) => Number(c.id));
                 if (visibleIds.length === 0) return;
                 const allSelected = visibleIds.every((id) => this.selectedIds.includes(id));
                 if (allSelected) {
                     this.selectedIds = this.selectedIds.filter((id) => !visibleIds.includes(id));
                 } else {
                     this.selectedIds = Array.from(new Set([...this.selectedIds, ...visibleIds]));
                 }
             },
             async submitReinscription() {
                 if (!this.groupeId) {
                     this.errorMsg = @js(__('Veuillez sélectionner un groupe de l’année active.'));
                     return;
                 }
                 if (this.selectedIds.length === 0) {
                     this.errorMsg = @js(__('Veuillez cocher au moins un apprenant à inscrire.'));
                     return;
                 }
                 this.submitting = true;
                 this.errorMsg = '';
                 const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                 try {
                     const res = await fetch(@js(route('apprenants.reinscription.store')), {
                         method: 'POST',
                         headers: {
                             'Accept': 'application/json',
                             'Content-Type': 'application/json',
                             'X-Requested-With': 'XMLHttpRequest',
                             'X-CSRF-TOKEN': csrf,
                         },
                         body: JSON.stringify({
                             groupe_id: Number(this.groupeId),
                             apprenant_ids: this.selectedIds,
                             reactiver: this.reactiver,
                         }),
                     });
                     const data = await res.json().catch(() => ({}));
                     if (!res.ok || data.success === false) {
                         this.errorMsg = data.message || @js(__('Erreur lors de la réinscription.'));
                         return;
                     }
                     this.$store.activeUi.closeModal(@js($reinscriptionModalId));
                     this.$store.activeUi.notify({
                         type: 'success',
                         message: data.message || @js(__('Apprenants réinscrits avec succès.')),
                     });
                     window.dispatchEvent(new CustomEvent('gapp:saved', {
                         detail: {
                             entity: 'apprenant',
                             channel: @js($channel ?? 'apprenant'),
                             mode: 'reinscription',
                         },
                     }));
                 } catch (err) {
                     this.errorMsg = err?.message || @js(__('Erreur réseau lors de la réinscription.'));
                 } finally {
                     this.submitting = false;
                 }
             }
         }"
         @aui-select-change="groupeId = $event.detail.value || ''; errorMsg = '';">
        <button type="button"
                @click="openModal()"
                class="aui-btn aui-btn-secondary aui-btn-sm"
                title="{{ __('Inscrire des apprenants existants d’une année précédente dans un groupe de l’année active') }}">
            <i class="fas fa-user-plus"></i>
            <span>{{ __('Inscrire des apprenants existants') }}</span>
        </button>

        <x-ui.modal :name="$reinscriptionModalId"
                    :id="$reinscriptionModalId"
                    :title="__('Inscrire des apprenants existants')"
                    size="lg">
            <form @submit.prevent="submitReinscription()" class="space-y-4">
                <p class="text-sm leading-relaxed" style="color: var(--aui-text-secondary);">
                    {{ __('Rattachez des apprenants déjà enregistrés (ex. 1re année) à un groupe de l’année active sans perdre leur historique.') }}
                    <template x-if="activeAnneeLabel">
                        <span class="font-semibold" style="color: var(--aui-text);" x-text="' (' + activeAnneeLabel + ')'"></span>
                    </template>
                </p>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="aui-label">
                            {{ __('Groupe cible (année active)') }} <span style="color: var(--aui-danger);">*</span>
                        </label>
                        <x-ui.select name="reinscription_groupe_id"
                                     :options="$groupeOptions"
                                     :placeholder="__('Choisir un groupe...')"
                                     :search-placeholder="__('Filtrer les groupes...')"
                                     size="sm" />
                    </div>

                    <div>
                        <label for="{{ $reinscriptionModalId }}-search" class="aui-label">
                            {{ __('Rechercher un apprenant') }}
                        </label>
                        <input id="{{ $reinscriptionModalId }}-search"
                               type="search"
                               x-model="searchQuery"
                               @input="scheduleSearch()"
                               placeholder="{{ __('Nom, prénom ou matricule...') }}"
                               class="aui-input" />
                    </div>
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 text-xs" style="color: var(--aui-text-secondary);">
                    <input type="checkbox" x-model="reactiver" class="rounded border" />
                    <span>{{ __('Réactiver automatiquement les apprenants inactifs sélectionnés') }}</span>
                </label>

                <div class="rounded-lg border" style="border-color: var(--aui-border);">
                    <div class="flex items-center justify-between border-b px-3 py-2 text-xs"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);">
                        <button type="button"
                                @click="toggleAllVisible()"
                                class="font-medium hover:underline"
                                style="color: var(--aui-brand);">
                            {{ __('Tout cocher / décocher') }}
                        </button>
                        <span x-text="selectedIds.length + ' sélectionné(s)'"></span>
                    </div>

                    <div class="max-h-64 overflow-y-auto divide-y" style="border-color: var(--aui-border);">
                        <template x-if="loadingCandidates">
                            <div class="flex items-center justify-center gap-2 p-4 text-xs" style="color: var(--aui-text-muted);">
                                <span class="aui-spinner"></span>
                                <span>{{ __('Chargement des apprenants...') }}</span>
                            </div>
                        </template>

                        <template x-if="!loadingCandidates && candidates.length === 0">
                            <div class="p-4 text-center text-xs" style="color: var(--aui-text-muted);">
                                {{ __('Aucun apprenant existant disponible hors année active.') }}
                            </div>
                        </template>

                        <template x-for="cand in candidates" :key="cand.id">
                            <label class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2 text-xs transition-colors hover:opacity-95"
                                   style="color: var(--aui-text);">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <input type="checkbox"
                                           :checked="selectedIds.includes(Number(cand.id))"
                                           @change="toggleCandidate(cand.id)"
                                           class="rounded border" />
                                    <div class="min-w-0">
                                        <div class="truncate font-medium">
                                            <span x-text="cand.nom + ' ' + cand.prenom"></span>
                                            <span class="ml-1.5 text-[11px]" style="color: var(--aui-text-muted);" x-text="'[' + cand.matricule + ']'"></span>
                                        </div>
                                        <div class="truncate text-[11px]" style="color: var(--aui-text-muted);" x-text="cand.groupes_label"></div>
                                    </div>
                                </div>
                                <span class="aui-badge text-[10px]"
                                      :class="cand.actif ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="cand.actif ? 'Actif' : 'Inactif'"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <div x-show="errorMsg" x-cloak class="aui-alert aui-alert-danger text-sm">
                    <i class="fas fa-exclamation-circle"></i>
                    <span x-text="errorMsg"></span>
                </div>

                <div class="flex items-center justify-end gap-2 border-t pt-4" style="border-color: var(--aui-border);">
                    <button type="button"
                            @click="closeModal()"
                            class="aui-btn aui-btn-secondary aui-btn-sm"
                            :disabled="submitting">
                        {{ __('Core::msg.cancel') }}
                    </button>
                    <button type="submit"
                            class="aui-btn aui-btn-primary aui-btn-sm"
                            :disabled="submitting || selectedIds.length === 0">
                        <span x-show="submitting" class="aui-spinner mr-1"></span>
                        <i x-show="!submitting" class="fas fa-user-check text-xs"></i>
                        <span x-text="submitting ? @js(__('Inscription en cours...')) : @js(__('Inscrire dans le groupe'))"></span>
                    </button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endif
