{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'livrable';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'livrable',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCreationProjet::livrable.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCreationProjet::livrable.singular'),
        'bulkTitlePrefix' => __('PkgCreationProjet::livrable.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'livrable_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'localStorageKey' => 'gapp_defaults_livrable',
        'localStorageFields' => ['is_affichable_seulement_par_formateur'],
        'defaultFields' => [
            'nature_livrable_id' => '',
            'titre' => '',
            'projet_id' => '',
            'description' => '',
            'is_affichable_seulement_par_formateur' => false,
            'taches' => [],
        ],
        'urls' => [
            'store' => route('livrables.store'),
            'update' => route('livrables.update', ['livrable' => ':id']),
            'show' => route('livrables.show', ['livrable' => ':id']),
            'bulkUpdate' => route('livrables.bulkUpdate'),
            'dataCalcul' => route('livrables.dataCalcul'),
        ],
    ];
@endphp

@section('livrable-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCreationProjet::livrable.singular')"
    size="lg"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form space-y-4"
              @submit.prevent="submit()"
              novalidate>
            <div x-show="generalError"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
                <span x-text="generalError"></span>
            </div>

            <div x-show="mode === 'bulk'"
                 x-cloak
                 class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                <span>{{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}</span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('nature_livrable_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('nature_livrable_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nature_livrable_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nature_livrable_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nature_livrable_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::natureLivrable.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_nature_livrable_id"
                        name="nature_livrable_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.nature_livrable_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('nature_livrable_id') || isReadOnly('nature_livrable_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($natureLivrables ?? collect()) as $natureLivrable)
                            <option value="{{ $natureLivrable->id }}">
                                {{ $natureLivrable }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.nature_livrable_id" x-text="errors.nature_livrable_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::livrable.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre')"
                        :disabled="isLocked('titre')"
                        placeholder="{{ __('PkgCreationProjet::livrable.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_projet_id"
                        name="projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.projet_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('projet_id') || isReadOnly('projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($projets ?? collect()) as $projet)
                            <option value="{{ $projet->id }}">
                                {{ $projet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.projet_id" x-text="errors.projet_id?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('description')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="description"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_description"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_description" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::livrable.description')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.description }"
                        :readonly="isReadOnly('description')"
                        :disabled="isLocked('description')"
                        x-model="form.description"
                        @input="markBulkField('description')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_affichable_seulement_par_formateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_affichable_seulement_par_formateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_affichable_seulement_par_formateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_affichable_seulement_par_formateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::livrable.is_affichable_seulement_par_formateur')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_affichable_seulement_par_formateur" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_affichable_seulement_par_formateur"
                            name="is_affichable_seulement_par_formateur"
                            :disabled="isLocked('is_affichable_seulement_par_formateur') || isReadOnly('is_affichable_seulement_par_formateur')"
                            x-model="form.is_affichable_seulement_par_formateur"
                            @change="markBulkField('is_affichable_seulement_par_formateur')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_affichable_seulement_par_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_affichable_seulement_par_formateur" x-text="errors.is_affichable_seulement_par_formateur?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('taches')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="taches"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_taches"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_taches" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_taches"
                        name="taches[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.taches }"
                        :disabled="isLocked('taches') || isReadOnly('taches')"
                        multiple="multiple"
                    >
                        @foreach(($taches ?? collect()) as $tache)
                            <option value="{{ $tache->id }}">
                                {{ $tache }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.taches" x-text="errors.taches?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        <div class="aui-modal-footer justify-between">
            <span class="hidden text-xs sm:inline-flex sm:items-center sm:gap-1" style="color: var(--aui-text-muted);">
                <kbd class="aui-kbd">Ctrl</kbd>+<kbd class="aui-kbd">S</kbd>
                <span>{{ __('pour enregistrer') }}</span>
            </span>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="submit" form="{{ $modalIdPrefix }}-form" class="aui-btn aui-btn-primary" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['livrable-form']);
        }, $__env, $__env))();
    }
@endphp
