@php
    $channel = $channel ?? 'suiviAccompagnement';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $typeLabels = \Modules\PkgTableauBord\Models\SuiviAccompagnement::getTypeLabels();

    $formModalConfig = [
        'entity' => 'suiviAccompagnement',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgTableauBord::suiviAccompagnement.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgTableauBord::suiviAccompagnement.singular'),
        'bulkTitlePrefix' => __('PkgTableauBord::suiviAccompagnement.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'suiviAccompagnement_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'realisation_tache_id' => '',
            'type_remediation' => \Modules\PkgTableauBord\Models\SuiviAccompagnement::TYPE_INDIVIDUELLE,
            'formateur_id' => '',
            'est_traite' => false,
            'diagnostic' => '',
            'traite_le' => '',
            'constat_accompagnement' => '',
        ],
        'urls' => [
            'store' => route('suiviAccompagnements.store'),
            'update' => route('suiviAccompagnements.update', ['suiviAccompagnement' => ':id']),
            'show' => route('suiviAccompagnements.show', ['suiviAccompagnement' => ':id']),
            'bulkUpdate' => route('suiviAccompagnements.bulkUpdate'),
            'dataCalcul' => route('suiviAccompagnements.dataCalcul'),
        ],
    ];
@endphp

@section('suiviAccompagnement-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgTableauBord::suiviAccompagnement.singular')"
    size="lg"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
            <form id="{{ $modalIdPrefix }}-form"
                  class="crud-form custom-form space-y-5"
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

                <div class="space-y-3">
                    <h6 class="border-b pb-1.5 text-xs font-semibold uppercase tracking-wide"
                        style="border-color: var(--aui-border); color: var(--aui-brand);">
                        {{ __('Cible') }}
                    </h6>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <div class="md:col-span-6" x-show="canEditField('realisation_tache_id')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk' && !isLocked('realisation_tache_id')"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="realisation_tache_id"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_realisation_tache_id"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_realisation_tache_id" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <select
                                id="{{ $modalIdPrefix }}_realisation_tache_id"
                                name="realisation_tache_id"
                                class="aui-select select2"
                                :class="{ 'aui-input-error': errors.realisation_tache_id }"
                                :required="mode !== 'bulk'"
                                :disabled="isLocked('realisation_tache_id') || isReadOnly('realisation_tache_id')"
                            >
                                <option value="">{{ __('Sélectionnez une option') }}</option>
                                @foreach(($realisationTaches ?? collect()) as $realisationTache)
                                    <option value="{{ $realisationTache->id }}">
                                        {{ $realisationTache }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="aui-error" x-show="errors.realisation_tache_id" x-text="errors.realisation_tache_id?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('formateur_id')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk' && !isLocked('formateur_id')"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="formateur_id"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_formateur_id"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_formateur_id" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgFormation::formateur.singular')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk' && !isLocked('formateur_id')">*</span>
                                </label>
                            </div>
                            <select
                                id="{{ $modalIdPrefix }}_formateur_id"
                                name="formateur_id"
                                class="aui-select select2"
                                :class="{ 'aui-input-error': errors.formateur_id }"
                                :required="mode !== 'bulk' && !isLocked('formateur_id')"
                                :disabled="isLocked('formateur_id') || isReadOnly('formateur_id')"
                            >
                                <option value="">{{ __('Sélectionnez une option') }}</option>
                                @foreach(($formateurs ?? collect()) as $formateur)
                                    <option value="{{ $formateur->id }}">
                                        {{ $formateur }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="aui-error" x-show="errors.formateur_id" x-text="errors.formateur_id?.[0]"></p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <h6 class="border-b pb-1.5 text-xs font-semibold uppercase tracking-wide"
                        style="border-color: var(--aui-border); color: var(--aui-brand);">
                        {{ __('Accompagnement') }}
                    </h6>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <div class="md:col-span-4" x-show="canEditField('type_remediation')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="type_remediation"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_type_remediation"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_type_remediation" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <select
                                id="{{ $modalIdPrefix }}_type_remediation"
                                name="type_remediation"
                                class="aui-select"
                                :class="{ 'aui-input-error': errors.type_remediation }"
                                :required="mode !== 'bulk'"
                                :disabled="isLocked('type_remediation') || isReadOnly('type_remediation')"
                                x-model="form.type_remediation"
                                @change="markBulkField('type_remediation')"
                            >
                                <option value="">{{ __('Sélectionnez un type') }}</option>
                                @foreach(\Modules\PkgTableauBord\Models\SuiviAccompagnement::getTypesValides() as $typeCode)
                                    <option value="{{ $typeCode }}">{{ $typeLabels[$typeCode] ?? $typeCode }}</option>
                                @endforeach
                            </select>
                            <p class="aui-error" x-show="errors.type_remediation" x-text="errors.type_remediation?.[0]"></p>
                        </div>

                        <div class="md:col-span-4" x-show="canEditField('est_traite')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="est_traite"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_est_traite"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_est_traite" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <label for="{{ $modalIdPrefix }}_est_traite" class="aui-switch mt-1">
                                <input
                                    type="checkbox"
                                    class="aui-switch-input"
                                    id="{{ $modalIdPrefix }}_est_traite"
                                    name="est_traite"
                                    :disabled="isLocked('est_traite') || isReadOnly('est_traite')"
                                    x-model="form.est_traite"
                                    @change="markBulkField('est_traite')"
                                >
                                <span class="aui-switch-track"></span>
                                <span class="text-xs font-medium"
                                      style="color: var(--aui-text-secondary);"
                                      x-text="form.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                            </label>
                            <p class="aui-error" x-show="errors.est_traite" x-text="errors.est_traite?.[0]"></p>
                        </div>

                        <div class="md:col-span-4" x-show="canEditField('traite_le')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="traite_le"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_traite_le"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_traite_le" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.traite_le')) }}</span>
                                </label>
                            </div>
                            <input
                                id="{{ $modalIdPrefix }}_traite_le"
                                name="traite_le"
                                type="text"
                                class="aui-input datetimepicker"
                                :class="{ 'aui-input-error': errors.traite_le }"
                                :readonly="isReadOnly('traite_le')"
                                :disabled="isLocked('traite_le')"
                                placeholder="YYYY-MM-DD HH:mm"
                                x-model="form.traite_le"
                                @input="markBulkField('traite_le')"
                            >
                            <p class="aui-error" x-show="errors.traite_le" x-text="errors.traite_le?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('diagnostic')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="diagnostic"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_diagnostic"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_diagnostic" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.diagnostic')) }}</span>
                                </label>
                            </div>
                            <textarea
                                id="{{ $modalIdPrefix }}_diagnostic"
                                name="diagnostic"
                                rows="4"
                                class="aui-textarea"
                                :class="{ 'aui-input-error': errors.diagnostic }"
                                :readonly="isReadOnly('diagnostic')"
                                :disabled="isLocked('diagnostic')"
                                x-model="form.diagnostic"
                                @input="markBulkField('diagnostic')"
                            ></textarea>
                            <p class="aui-error" x-show="errors.diagnostic" x-text="errors.diagnostic?.[0]"></p>
                        </div>

                        <div class="md:col-span-6" x-show="canEditField('constat_accompagnement')">
                            <div class="mb-1 flex items-center gap-2">
                                <input
                                    x-show="mode === 'bulk'"
                                    x-cloak
                                    type="checkbox"
                                    class="aui-checkbox"
                                    value="constat_accompagnement"
                                    x-model="bulkFields"
                                    id="{{ $modalIdPrefix }}_bulk_field_constat_accompagnement"
                                    title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                >
                                <label for="{{ $modalIdPrefix }}_constat_accompagnement" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.constat_accompagnement')) }}</span>
                                </label>
                            </div>
                            <textarea
                                id="{{ $modalIdPrefix }}_constat_accompagnement"
                                name="constat_accompagnement"
                                rows="4"
                                class="aui-textarea"
                                :class="{ 'aui-input-error': errors.constat_accompagnement }"
                                :readonly="isReadOnly('constat_accompagnement')"
                                :disabled="isLocked('constat_accompagnement')"
                                x-model="form.constat_accompagnement"
                                @input="markBulkField('constat_accompagnement')"
                            ></textarea>
                            <p class="aui-error" x-show="errors.constat_accompagnement" x-text="errors.constat_accompagnement?.[0]"></p>
                        </div>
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
            unset($this->sections['suiviAccompagnement-form']);
        }, $__env, $__env))();
    }
@endphp
