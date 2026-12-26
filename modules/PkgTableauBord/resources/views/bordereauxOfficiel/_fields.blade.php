{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'bordereauxOfficiel';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'bordereauxOfficiel',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgTableauBord::bordereauxOfficiel.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgTableauBord::bordereauxOfficiel.singular'),
        'bulkTitlePrefix' => __('PkgTableauBord::bordereauxOfficiel.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'bordereauxOfficiel_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'module_id' => '',
            'groupe_id' => '',
            'annee_formation_id' => '',
            'nb_apprenants' => '',
            'taux_conformite_calcul' => '',
            'statut' => '',
            'date_scellement' => '',
            'hash_signature' => '',
            'genere_par_user_id' => '',
        ],
        'urls' => [
            'store' => route('bordereauxOfficiels.store'),
            'update' => route('bordereauxOfficiels.update', ['bordereauxOfficiel' => ':id']),
            'show' => route('bordereauxOfficiels.show', ['bordereauxOfficiel' => ':id']),
            'bulkUpdate' => route('bordereauxOfficiels.bulkUpdate'),
            'dataCalcul' => route('bordereauxOfficiels.dataCalcul'),
        ],
    ];
@endphp

@section('bordereauxOfficiel-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgTableauBord::bordereauxOfficiel.singular')"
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
                <div class="md:col-span-6" x-show="canEditField('module_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('module_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="module_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_module_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_module_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::module.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_module_id"
                        name="module_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.module_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('module_id') || isReadOnly('module_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($modules ?? collect()) as $module)
                            <option value="{{ $module->id }}">
                                {{ $module }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.module_id" x-text="errors.module_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('groupe_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('groupe_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="groupe_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_groupe_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_groupe_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_groupe_id"
                        name="groupe_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.groupe_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('groupe_id') || isReadOnly('groupe_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($groupes ?? collect()) as $groupe)
                            <option value="{{ $groupe->id }}">
                                {{ $groupe }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.groupe_id" x-text="errors.groupe_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('annee_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('annee_formation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="annee_formation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_annee_formation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_annee_formation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_annee_formation_id"
                        name="annee_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.annee_formation_id }"
                        :disabled="isLocked('annee_formation_id') || isReadOnly('annee_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($anneeFormations ?? collect()) as $anneeFormation)
                            <option value="{{ $anneeFormation->id }}">
                                {{ $anneeFormation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.annee_formation_id" x-text="errors.annee_formation_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('nb_apprenants')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nb_apprenants"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nb_apprenants"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nb_apprenants" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.nb_apprenants')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nb_apprenants"
                        name="nb_apprenants"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.nb_apprenants }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('nb_apprenants')"
                        :disabled="isLocked('nb_apprenants')"
                        placeholder="{{ __('PkgTableauBord::bordereauxOfficiel.nb_apprenants') }}"
                        x-model="form.nb_apprenants"
                        @input="markBulkField('nb_apprenants')"
                    >

                    <p class="aui-error" x-show="errors.nb_apprenants" x-text="errors.nb_apprenants?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('taux_conformite_calcul')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="taux_conformite_calcul"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_taux_conformite_calcul"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_taux_conformite_calcul" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.taux_conformite_calcul')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_taux_conformite_calcul"
                        name="taux_conformite_calcul"
                        type="number"
                        step="0.01"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.taux_conformite_calcul }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('taux_conformite_calcul')"
                        :disabled="isLocked('taux_conformite_calcul')"
                        placeholder="{{ __('PkgTableauBord::bordereauxOfficiel.taux_conformite_calcul') }}"
                        x-model="form.taux_conformite_calcul"
                        @input="markBulkField('taux_conformite_calcul')"
                    >

                    <p class="aui-error" x-show="errors.taux_conformite_calcul" x-text="errors.taux_conformite_calcul?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('statut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="statut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_statut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_statut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.statut')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_statut"
                        name="statut"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.statut }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('statut')"
                        :disabled="isLocked('statut')"
                        placeholder="{{ __('PkgTableauBord::bordereauxOfficiel.statut') }}"
                        x-model="form.statut"
                        @input="markBulkField('statut')"
                    >

                    <p class="aui-error" x-show="errors.statut" x-text="errors.statut?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_scellement')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_scellement"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_scellement"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_scellement" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.date_scellement')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_scellement"
                        name="date_scellement"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_scellement }"
                        :readonly="isReadOnly('date_scellement')"
                        :disabled="isLocked('date_scellement')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_scellement"
                        @input="markBulkField('date_scellement')"
                    >

                    <p class="aui-error" x-show="errors.date_scellement" x-text="errors.date_scellement?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('hash_signature')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="hash_signature"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_hash_signature"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_hash_signature" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.hash_signature')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_hash_signature"
                        name="hash_signature"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.hash_signature }"
                        :readonly="isReadOnly('hash_signature')"
                        :disabled="isLocked('hash_signature')"
                        placeholder="{{ __('PkgTableauBord::bordereauxOfficiel.hash_signature') }}"
                        x-model="form.hash_signature"
                        @input="markBulkField('hash_signature')"
                    >

                    <p class="aui-error" x-show="errors.hash_signature" x-text="errors.hash_signature?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('genere_par_user_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('genere_par_user_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="genere_par_user_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_genere_par_user_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_genere_par_user_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_genere_par_user_id"
                        name="genere_par_user_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.genere_par_user_id }"
                        :disabled="isLocked('genere_par_user_id') || isReadOnly('genere_par_user_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($genereParUsers ?? collect()) as $user)
                            <option value="{{ $user->id }}">
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.genere_par_user_id" x-text="errors.genere_par_user_id?.[0]"></p>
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
            unset($this->sections['bordereauxOfficiel-form']);
        }, $__env, $__env))();
    }
@endphp
