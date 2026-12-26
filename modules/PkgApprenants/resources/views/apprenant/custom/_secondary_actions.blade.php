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
