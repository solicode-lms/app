<x-ui.modal
    id="gapp-studio-field-modal"
    name="gapp-studio-field-modal"
    :title="__('Nouveau champ')"
    size="md"
    :flush="true"
>
    <form @submit.prevent="createNewField()" class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-3 overflow-y-auto p-5 text-xs">
            <div class="rounded-lg border px-3 py-2 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">
                {{ __('Nouveau champ sur') }} <strong style="color: var(--aui-text);" x-text="$store.gappStudio.currentModel?.name || ''"></strong>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label class="aui-label">{{ __('Nom technique *') }}</label>
                    <input type="text" class="aui-input aui-input-sm" x-model="newFieldForm.name" required placeholder="ex: code_interne">
                </div>
                <div class="md:col-span-6">
                    <label class="aui-label">{{ __('Type *') }}</label>
                    <select class="aui-select aui-select-sm" x-model="newFieldForm.data_type">
                        <template x-for="t in $store.gappStudio.fieldTypes" :key="'nft-' + t">
                            <option :value="t" x-text="t"></option>
                        </template>
                    </select>
                </div>
                <div class="md:col-span-6">
                    <label class="aui-label">{{ __('Colonne SQL (optionnel)') }}</label>
                    <input type="text" class="aui-input aui-input-sm" x-model="newFieldForm.column_name" placeholder="{{ __('Auto depuis nom') }}">
                </div>
                <div class="md:col-span-6">
                    <label class="aui-label">{{ __('Valeur par défaut') }}</label>
                    <input type="text" class="aui-input aui-input-sm" x-model="newFieldForm.default_value" placeholder="null">
                </div>
                <div class="flex flex-wrap gap-4 md:col-span-12">
                    <label for="gapp-nf-nullable" class="inline-flex cursor-pointer items-center gap-1.5" style="color: var(--aui-text);">
                        <input type="checkbox" class="aui-switch" id="gapp-nf-nullable" x-model="newFieldForm.db_nullable">
                        <span>db_nullable</span>
                    </label>
                    <label for="gapp-nf-unique" class="inline-flex cursor-pointer items-center gap-1.5" style="color: var(--aui-text);">
                        <input type="checkbox" class="aui-switch" id="gapp-nf-unique" x-model="newFieldForm.db_unique">
                        <span>db_unique</span>
                    </label>
                    <label for="gapp-nf-table" class="inline-flex cursor-pointer items-center gap-1.5" style="color: var(--aui-text);">
                        <input type="checkbox" class="aui-switch" id="gapp-nf-table" x-model="newFieldForm.displayInTable">
                        <span>InTable</span>
                    </label>
                    <label for="gapp-nf-form" class="inline-flex cursor-pointer items-center gap-1.5" style="color: var(--aui-text);">
                        <input type="checkbox" class="aui-switch" id="gapp-nf-form" x-model="newFieldForm.displayInForm">
                        <span>InForm</span>
                    </label>
                    <label for="gapp-nf-req" class="inline-flex cursor-pointer items-center gap-1.5" style="color: var(--aui-text);">
                        <input type="checkbox" class="aui-switch" id="gapp-nf-req" x-model="newFieldForm.required">
                        <span>Required</span>
                    </label>
                </div>
                <div class="space-y-2 md:col-span-12">
                    <label for="gapp-nf-calc" class="inline-flex cursor-pointer items-center gap-2 font-semibold" style="color: var(--aui-text);">
                        <input type="checkbox" class="aui-switch" id="gapp-nf-calc" x-model="newFieldForm.calculable">
                        <span>{{ __('Champ calculable') }}</span>
                    </label>
                    <textarea x-show="newFieldForm.calculable"
                              class="aui-textarea font-mono text-xs"
                              rows="2"
                              x-model="newFieldForm.calculable_sql"
                              placeholder="SELECT ..."></textarea>
                </div>
                <div class="md:col-span-12">
                    <label class="aui-label">{{ __('Description') }}</label>
                    <input type="text" class="aui-input aui-input-sm" x-model="newFieldForm.description" placeholder="{{ __('Description du champ...') }}">
                </div>
            </div>
        </div>

        <div class="aui-modal-footer justify-end">
            <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="closeNewFieldModal()">{{ __('Annuler') }}</button>
            <button type="submit" class="aui-btn aui-btn-success aui-btn-sm" :disabled="$store.gappStudio.savingKey === 'create-field'">
                <i class="fas fa-plus"></i>
                <span>{{ __('Créer le champ') }}</span>
            </button>
        </div>
    </form>
</x-ui.modal>
