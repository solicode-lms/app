{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'chapitre';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'chapitre',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCompetences::chapitre.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCompetences::chapitre.singular'),
        'bulkTitlePrefix' => __('PkgCompetences::chapitre.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'chapitre_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'ordre' => '',
            'code' => '',
            'nom' => '',
            'unite_apprentissage_id' => '',
            'duree_en_heure' => '',
            'isOfficiel' => false,
            'lien' => '',
            'description' => '',
            'etape' => '',
            'type_chapitre' => '',
            'is_imitation_ua' => false,
        ],
        'urls' => [
            'store' => route('chapitres.store'),
            'update' => route('chapitres.update', ['chapitre' => ':id']),
            'show' => route('chapitres.show', ['chapitre' => ':id']),
            'bulkUpdate' => route('chapitres.bulkUpdate'),
            'dataCalcul' => route('chapitres.dataCalcul'),
        ],
    ];
@endphp

@section('chapitre-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCompetences::chapitre.singular')"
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
                <div class="md:col-span-6" x-show="canEditField('ordre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="ordre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_ordre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_ordre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.ordre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgCompetences::chapitre.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('code')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="code"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_code"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_code" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.code')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_code"
                        name="code"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.code }"
                        :readonly="isReadOnly('code')"
                        :disabled="isLocked('code')"
                        placeholder="{{ __('PkgCompetences::chapitre.code') }}"
                        x-model="form.code"
                        @input="markBulkField('code')"
                    >

                    <p class="aui-error" x-show="errors.code" x-text="errors.code?.[0]"></p>
                </div>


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
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.nom')) }}</span>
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
                        placeholder="{{ __('PkgCompetences::chapitre.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('unite_apprentissage_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('unite_apprentissage_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="unite_apprentissage_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_unite_apprentissage_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_unite_apprentissage_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_unite_apprentissage_id"
                        name="unite_apprentissage_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.unite_apprentissage_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('unite_apprentissage_id') || isReadOnly('unite_apprentissage_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($uniteApprentissages ?? collect()) as $uniteApprentissage)
                            <option value="{{ $uniteApprentissage->id }}">
                                {{ $uniteApprentissage }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.unite_apprentissage_id" x-text="errors.unite_apprentissage_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('duree_en_heure')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="duree_en_heure"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_duree_en_heure"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_duree_en_heure" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.duree_en_heure')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_duree_en_heure"
                        name="duree_en_heure"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.duree_en_heure }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('duree_en_heure')"
                        :disabled="isLocked('duree_en_heure')"
                        placeholder="{{ __('PkgCompetences::chapitre.duree_en_heure') }}"
                        x-model="form.duree_en_heure"
                        @input="markBulkField('duree_en_heure')"
                    >

                    <p class="aui-error" x-show="errors.duree_en_heure" x-text="errors.duree_en_heure?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('isOfficiel')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="isOfficiel"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_isOfficiel"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_isOfficiel" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.isOfficiel')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_isOfficiel" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_isOfficiel"
                            name="isOfficiel"
                            :disabled="isLocked('isOfficiel') || isReadOnly('isOfficiel')"
                            x-model="form.isOfficiel"
                            @change="markBulkField('isOfficiel')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.isOfficiel ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.isOfficiel" x-text="errors.isOfficiel?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('lien')">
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
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.lien')) }}</span>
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
                        placeholder="{{ __('PkgCompetences::chapitre.lien') }}"
                        x-model="form.lien"
                        @input="markBulkField('lien')"
                    >

                    <p class="aui-error" x-show="errors.lien" x-text="errors.lien?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.description')) }}</span>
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


                <div class="md:col-span-6" x-show="canEditField('etape')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etape"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etape"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etape" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.etape')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_etape"
                        name="etape"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.etape }"
                        :readonly="isReadOnly('etape')"
                        :disabled="isLocked('etape')"
                        placeholder="{{ __('PkgCompetences::chapitre.etape') }}"
                        x-model="form.etape"
                        @input="markBulkField('etape')"
                    >

                    <p class="aui-error" x-show="errors.etape" x-text="errors.etape?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('type_chapitre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="type_chapitre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_type_chapitre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_type_chapitre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.type_chapitre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_type_chapitre"
                        name="type_chapitre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.type_chapitre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('type_chapitre')"
                        :disabled="isLocked('type_chapitre')"
                        placeholder="{{ __('PkgCompetences::chapitre.type_chapitre') }}"
                        x-model="form.type_chapitre"
                        @input="markBulkField('type_chapitre')"
                    >

                    <p class="aui-error" x-show="errors.type_chapitre" x-text="errors.type_chapitre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_imitation_ua')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_imitation_ua"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_imitation_ua"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_imitation_ua" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.is_imitation_ua')) }}</span>
                        </label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_is_imitation_ua" class="aui-switch mt-1">
                        <input
                            type="checkbox"
                            class="aui-switch-input"
                            id="{{ $modalIdPrefix }}_is_imitation_ua"
                            name="is_imitation_ua"
                            :disabled="isLocked('is_imitation_ua') || isReadOnly('is_imitation_ua')"
                            x-model="form.is_imitation_ua"
                            @change="markBulkField('is_imitation_ua')"
                        >
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium"
                              style="color: var(--aui-text-secondary);"
                              x-text="form.is_imitation_ua ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>

                    <p class="aui-error" x-show="errors.is_imitation_ua" x-text="errors.is_imitation_ua?.[0]"></p>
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
            unset($this->sections['chapitre-form']);
        }, $__env, $__env))();
    }
@endphp
