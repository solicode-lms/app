{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'livrablesRealisation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'livrablesRealisation',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationProjets::livrablesRealisation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationProjets::livrablesRealisation.singular'),
        'bulkTitlePrefix' => __('PkgRealisationProjets::livrablesRealisation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'livrablesRealisation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'livrable_id' => '',
            'lien' => '',
            'titre' => '',
            'description' => '',
            'realisation_projet_id' => '',
        ],
        'urls' => [
            'store' => route('livrablesRealisations.store'),
            'update' => route('livrablesRealisations.update', ['livrablesRealisation' => ':id']),
            'show' => route('livrablesRealisations.show', ['livrablesRealisation' => ':id']),
            'bulkUpdate' => route('livrablesRealisations.bulkUpdate'),
            'dataCalcul' => route('livrablesRealisations.dataCalcul'),
        ],
    ];
@endphp

@section('livrablesRealisation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationProjets::livrablesRealisation.singular')"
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
                <div class="md:col-span-6" x-show="canEditField('livrable_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('livrable_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="livrable_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_livrable_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_livrable_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::livrable.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_livrable_id"
                        name="livrable_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.livrable_id }"
                        :required="mode !== 'bulk'"
                        data-scope-edit-source-field="realisation_projet_id"
                        data-scope-edit-api-url="{{ \Illuminate\Support\Facades\Route::has('livrables.getData') ? route('livrables.getData') : '' }}"
                        data-scope-edit-filter="realisation_projet_id"
                        :disabled="isLocked('livrable_id') || isReadOnly('livrable_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($livrables ?? collect()) as $livrable)
                            <option value="{{ $livrable->id }}">
                                {{ $livrable }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.livrable_id" x-text="errors.livrable_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('lien')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="lien"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_lien"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_lien" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.lien')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_lien"
                        name="lien"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.lien }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('lien')"
                        :disabled="isLocked('lien')"
                        placeholder="{{ __('PkgRealisationProjets::livrablesRealisation.lien') }}"
                        x-model="form.lien"
                        @input="markBulkField('lien')"
                    >

                    <p class="aui-error" x-show="errors.lien" x-text="errors.lien?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.titre')) }}</span>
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
                        placeholder="{{ __('PkgRealisationProjets::livrablesRealisation.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgRealisationProjets::livrablesRealisation.description')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('realisation_projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('realisation_projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisation_projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisation_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisation_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_realisation_projet_id"
                        name="realisation_projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_projet_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('realisation_projet_id') || isReadOnly('realisation_projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationProjets ?? collect()) as $realisationProjet)
                            <option value="{{ $realisationProjet->id }}">
                                {{ $realisationProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.realisation_projet_id" x-text="errors.realisation_projet_id?.[0]"></p>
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
            unset($this->sections['livrablesRealisation-form']);
        }, $__env, $__env))();
    }
@endphp
