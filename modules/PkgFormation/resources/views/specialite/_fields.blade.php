{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'specialite';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'specialite',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::specialite.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::specialite.singular'),
        'bulkTitlePrefix' => __('PkgFormation::specialite.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'specialite_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'nom' => '',
            'description' => '',
            'formateurs' => [],
        ],
        'urls' => [
            'store' => route('specialites.store'),
            'update' => route('specialites.update', ['specialite' => ':id']),
            'show' => route('specialites.show', ['specialite' => ':id']),
            'bulkUpdate' => route('specialites.bulkUpdate'),
            'dataCalcul' => route('specialites.dataCalcul'),
        ],
    ];
@endphp

@section('specialite-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgFormation::specialite.singular')"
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
                <div class="md:col-span-6" x-show="canEditField('nom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::specialite.nom')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nom"
                        name="nom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.nom }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('nom')"
                        :disabled="isLocked('nom')"
                        placeholder="{{ __('PkgFormation::specialite.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgFormation::specialite.description')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('formateurs')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="formateurs"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_formateurs"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_formateurs" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::formateur.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_formateurs"
                        name="formateurs[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.formateurs }"
                        :disabled="isLocked('formateurs') || isReadOnly('formateurs')"
                        multiple="multiple"
                    >
                        @foreach(($formateurs ?? collect()) as $formateur)
                            <option value="{{ $formateur->id }}">
                                {{ $formateur }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.formateurs" x-text="errors.formateurs?.[0]"></p>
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
            unset($this->sections['specialite-form']);
        }, $__env, $__env))();
    }
@endphp
