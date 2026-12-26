@extends('PkgGapp::eMetadatum._fields')

@php
    $channel = $channel ?? 'eMetadatum';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $metadataGuides = $metadataGuides ?? app(\Modules\PkgGapp\Services\MetadataGuideService::class)->getAllGuidesKeyedByDefinitionId();

    $formModalConfig = [
        'entity' => 'eMetadatum',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::eMetadatum.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::eMetadatum.singular'),
        'bulkTitlePrefix' => __('PkgGapp::eMetadatum.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'eMetadatum_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'value_boolean' => false,
            'value_string' => '',
            'value_integer' => '',
            'value_float' => '',
            'value_date' => '',
            'value_datetime' => '',
            'value_enum' => '',
            'value_json' => '',
            'value_text' => '',
            'e_model_id' => '',
            'e_data_field_id' => '',
            'e_metadata_definition_id' => '',
        ],
        'urls' => [
            'store' => route('eMetadata.store'),
            'update' => route('eMetadata.update', ['eMetadatum' => ':id']),
            'show' => route('eMetadata.show', ['eMetadatum' => ':id']),
            'bulkUpdate' => route('eMetadata.bulkUpdate'),
            'dataCalcul' => route('eMetadata.dataCalcul'),
        ],
    ];
@endphp

@section('eMetadatum-form')
@once
<script>
    window.__gappMetadataGuides = @json($metadataGuides);
</script>
@endonce
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::eMetadatum.singular')"
    size="lg"
    :flush="true"
>
    <div x-data="{
            ...entityFormModal(@js($formModalConfig)),
            metadataGuides: window.__gappMetadataGuides || {},
            get currentGuide() {
                const id = this.form?.e_metadata_definition_id;
                return id ? (this.metadataGuides[String(id)] || null) : null;
            },
            activeValueType() {
                const raw = String(this.currentGuide?.type || '').trim().toLowerCase();
                return raw ? raw.charAt(0).toUpperCase() + raw.slice(1) : '';
            },
            isValueFieldVisible(expectedType) {
                if (this.mode === 'bulk') return true;
                if (!this.form?.e_metadata_definition_id) return false;
                return this.activeValueType().toLowerCase() === String(expectedType).toLowerCase();
            },
            applyExampleValue() {
                const guide = this.currentGuide;
                if (!guide || guide.example_value === undefined || guide.example_value === null) return;
                const type = this.activeValueType();
                const map = {
                    String: 'value_string',
                    Boolean: 'value_boolean',
                    Integer: 'value_integer',
                    Float: 'value_float',
                    Date: 'value_date',
                    Datetime: 'value_datetime',
                    Enum: 'value_enum',
                    Json: 'value_json',
                    Text: 'value_text',
                    Object: 'value_text',
                };
                const targetField = map[type];
                if (!targetField) return;
                if (type === 'Boolean') {
                    const normalized = String(guide.example_value).trim().toLowerCase();
                    this.form.value_boolean = ['1', 'true', 'oui', 'yes'].includes(normalized);
                } else {
                    this.form[targetField] = String(guide.example_value);
                }
                this.markBulkField(targetField);
                this.syncFormAdapters();
            },
            get jsonValidation() {
                const raw = String(this.form?.value_json ?? '').trim();
                if (!raw) return { valid: true, empty: true, message: '' };
                try {
                    JSON.parse(raw);
                    return { valid: true, empty: false, message: 'JSON valide' };
                } catch (e) {
                    return { valid: false, empty: false, message: e?.message || 'JSON invalide' };
                }
            }
         }"
         x-init="$watch('form.e_metadata_definition_id', (val, oldVal) => { if (mode === 'create' && val && String(val) !== String(oldVal ?? '')) { runDataCalcul(['value_json']); } })"
         x-cloak
         class="flex min-h-0 flex-1 flex-col">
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
                    <div class="md:col-span-6" x-show="canEditField('e_model_id')">
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk' && !isLocked('e_model_id')" x-cloak type="checkbox" class="aui-checkbox" value="e_model_id" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_e_model_id" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_e_model_id" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eModel.singular')) }}</label>
                        </div>
                        <select id="{{ $modalIdPrefix }}_e_model_id" name="e_model_id" class="aui-select select2" :class="{ 'aui-input-error': errors.e_model_id }" :disabled="isLocked('e_model_id') || isReadOnly('e_model_id')">
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($eModels ?? collect()) as $eModel)
                                <option value="{{ $eModel->id }}">{{ $eModel }}</option>
                            @endforeach
                        </select>
                        <p class="aui-error" x-show="errors.e_model_id" x-text="errors.e_model_id?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('e_data_field_id')">
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk' && !isLocked('e_data_field_id')" x-cloak type="checkbox" class="aui-checkbox" value="e_data_field_id" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_e_data_field_id" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_e_data_field_id" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eDataField.singular')) }}</label>
                        </div>
                        <select id="{{ $modalIdPrefix }}_e_data_field_id" name="e_data_field_id" class="aui-select select2" :class="{ 'aui-input-error': errors.e_data_field_id }" :disabled="isLocked('e_data_field_id') || isReadOnly('e_data_field_id')">
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($eDataFields ?? collect()) as $eDataField)
                                <option value="{{ $eDataField->id }}">{{ $eDataField }}</option>
                            @endforeach
                        </select>
                        <p class="aui-error" x-show="errors.e_data_field_id" x-text="errors.e_data_field_id?.[0]"></p>
                    </div>

                    <div class="space-y-2.5 md:col-span-12" x-show="canEditField('e_metadata_definition_id')">
                        <div>
                            <div class="mb-1 flex items-center gap-2">
                                <input x-show="mode === 'bulk' && !isLocked('e_metadata_definition_id')" x-cloak type="checkbox" class="aui-checkbox" value="e_metadata_definition_id" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_e_metadata_definition_id" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                                <label for="{{ $modalIdPrefix }}_e_metadata_definition_id" class="aui-label mb-0">
                                    <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.singular')) }}</span>
                                    <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                                </label>
                            </div>
                            <select id="{{ $modalIdPrefix }}_e_metadata_definition_id" name="e_metadata_definition_id" class="aui-select select2" :class="{ 'aui-input-error': errors.e_metadata_definition_id }" :required="mode !== 'bulk'" :disabled="isLocked('e_metadata_definition_id') || isReadOnly('e_metadata_definition_id')">
                                <option value="">{{ __('Sélectionnez une option') }}</option>
                                @foreach(($eMetadataDefinitions ?? collect()) as $eMetadataDefinition)
                                    <option value="{{ $eMetadataDefinition->id }}">{{ $eMetadataDefinition }}</option>
                                @endforeach
                            </select>
                            <p class="aui-error" x-show="errors.e_metadata_definition_id" x-text="errors.e_metadata_definition_id?.[0]"></p>
                        </div>

                        <div class="rounded-lg border p-3 text-xs space-y-2"
                             style="border-color: var(--aui-brand); background-color: var(--aui-surface-subtle);"
                             x-show="currentGuide"
                             x-cloak>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 font-semibold" style="color: var(--aui-brand);">
                                    <i class="fas fa-book-open"></i>
                                    <span>{{ __('PkgGapp::eMetadatum.guide_metadata') }} :</span>
                                    <span x-text="currentGuide?.name"></span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="aui-badge aui-badge-brand" x-text="currentGuide?.type"></span>
                                    <span class="aui-badge aui-badge-info" x-text="String(currentGuide?.scope).toLowerCase() === 'model' ? '{{ __('Modèle') }}' : '{{ __('Champ') }}'"></span>
                                    <span class="aui-badge aui-badge-neutral" x-show="currentGuide?.groupe" x-text="currentGuide?.groupe"></span>
                                    <span class="aui-badge" :class="currentGuide?.supported_v3 ? 'aui-badge-success' : 'aui-badge-warning'" x-text="currentGuide?.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                                </div>
                            </div>
                            <p style="color: var(--aui-text);" x-show="currentGuide?.description" x-text="currentGuide?.description"></p>
                            <p class="flex items-start gap-1.5" style="color: var(--aui-text-secondary);" x-show="currentGuide?.aide_saisie">
                                <i class="fas fa-lightbulb mt-0.5" style="color: var(--aui-status-warning-text);"></i>
                                <span x-text="currentGuide?.aide_saisie"></span>
                            </p>
                            <div x-show="currentGuide?.example_value" class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold" style="color: var(--aui-text-muted);">{{ __('Exemple prêt à appliquer') }}</span>
                                    <button type="button" class="aui-btn aui-btn-soft aui-btn-xs" @click="applyExampleValue()">
                                        <i class="fas fa-magic"></i>
                                        <span>{{ __("Appliquer l'exemple") }}</span>
                                    </button>
                                </div>
                                <pre class="max-h-36 overflow-auto rounded-md border p-2 text-xs font-mono"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text);"
                                     x-text="currentGuide?.example_value"></pre>
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('value_boolean') && isValueFieldVisible('Boolean')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_boolean" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_boolean" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_boolean" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_boolean')) }}</label>
                        </div>
                        <label for="{{ $modalIdPrefix }}_value_boolean" class="aui-switch mt-1">
                            <input type="checkbox" class="aui-switch-input" id="{{ $modalIdPrefix }}_value_boolean" name="value_boolean" :disabled="isLocked('value_boolean') || isReadOnly('value_boolean')" x-model="form.value_boolean" @change="markBulkField('value_boolean')">
                            <span class="aui-switch-track"></span>
                            <span class="text-xs font-medium" style="color: var(--aui-text-secondary);" x-text="form.value_boolean ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                        </label>
                        <p class="aui-error" x-show="errors.value_boolean" x-text="errors.value_boolean?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('value_string') && isValueFieldVisible('String')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_string" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_string" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_string" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_string')) }}</label>
                        </div>
                        <input id="{{ $modalIdPrefix }}_value_string" name="value_string" type="text" class="aui-input" :class="{ 'aui-input-error': errors.value_string }" :readonly="isReadOnly('value_string')" :disabled="isLocked('value_string')" placeholder="{{ __('PkgGapp::eMetadatum.value_string') }}" x-model="form.value_string" @input="markBulkField('value_string')">
                        <p class="aui-error" x-show="errors.value_string" x-text="errors.value_string?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('value_integer') && isValueFieldVisible('Integer')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_integer" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_integer" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_integer" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_integer')) }}</label>
                        </div>
                        <input id="{{ $modalIdPrefix }}_value_integer" name="value_integer" type="number" class="aui-input aui-tabular" :class="{ 'aui-input-error': errors.value_integer }" :readonly="isReadOnly('value_integer')" :disabled="isLocked('value_integer')" placeholder="{{ __('PkgGapp::eMetadatum.value_integer') }}" x-model="form.value_integer" @input="markBulkField('value_integer')">
                        <p class="aui-error" x-show="errors.value_integer" x-text="errors.value_integer?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('value_float') && isValueFieldVisible('Float')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_float" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_float" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_float" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_float')) }}</label>
                        </div>
                        <input id="{{ $modalIdPrefix }}_value_float" name="value_float" type="number" step="0.01" class="aui-input aui-tabular" :class="{ 'aui-input-error': errors.value_float }" :readonly="isReadOnly('value_float')" :disabled="isLocked('value_float')" placeholder="{{ __('PkgGapp::eMetadatum.value_float') }}" x-model="form.value_float" @input="markBulkField('value_float')">
                        <p class="aui-error" x-show="errors.value_float" x-text="errors.value_float?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('value_date') && isValueFieldVisible('Date')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_date" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_date" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_date" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_date')) }}</label>
                        </div>
                        <input id="{{ $modalIdPrefix }}_value_date" name="value_date" type="text" class="aui-input datetimepicker" :class="{ 'aui-input-error': errors.value_date }" :readonly="isReadOnly('value_date')" :disabled="isLocked('value_date')" placeholder="YYYY-MM-DD HH:mm" x-model="form.value_date" @input="markBulkField('value_date')">
                        <p class="aui-error" x-show="errors.value_date" x-text="errors.value_date?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('value_datetime') && isValueFieldVisible('Datetime')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_datetime" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_datetime" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_datetime" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_datetime')) }}</label>
                        </div>
                        <input id="{{ $modalIdPrefix }}_value_datetime" name="value_datetime" type="text" class="aui-input datetimepicker" :class="{ 'aui-input-error': errors.value_datetime }" :readonly="isReadOnly('value_datetime')" :disabled="isLocked('value_datetime')" placeholder="YYYY-MM-DD HH:mm" x-model="form.value_datetime" @input="markBulkField('value_datetime')">
                        <p class="aui-error" x-show="errors.value_datetime" x-text="errors.value_datetime?.[0]"></p>
                    </div>

                    <div class="md:col-span-6" x-show="canEditField('value_enum') && isValueFieldVisible('Enum')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_enum" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_enum" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_enum" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_enum')) }}</label>
                        </div>
                        <input id="{{ $modalIdPrefix }}_value_enum" name="value_enum" type="text" class="aui-input" :class="{ 'aui-input-error': errors.value_enum }" :readonly="isReadOnly('value_enum')" :disabled="isLocked('value_enum')" placeholder="{{ __('PkgGapp::eMetadatum.value_enum') }}" x-model="form.value_enum" @input="markBulkField('value_enum')">
                        <p class="aui-error" x-show="errors.value_enum" x-text="errors.value_enum?.[0]"></p>
                    </div>

                    <div class="md:col-span-12" x-show="canEditField('value_json') && isValueFieldVisible('Json')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_json" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_json" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_json" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_json')) }}</label>
                        </div>
                        <textarea id="{{ $modalIdPrefix }}_value_json" name="value_json" rows="6" class="aui-textarea font-mono" :class="{ 'aui-input-error': errors.value_json || !jsonValidation.valid }" x-model="form.value_json" @input="markBulkField('value_json')"></textarea>
                        <div class="mt-1 text-xs" x-show="!jsonValidation.empty" x-cloak>
                            <span class="inline-flex items-center gap-1 font-medium" style="color: var(--aui-status-success-text);" x-show="jsonValidation.valid">
                                <i class="fas fa-check-circle"></i>
                                <span>{{ __('JSON valide') }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 font-medium" style="color: var(--aui-status-danger-text);" x-show="!jsonValidation.valid">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span x-text="jsonValidation.message"></span>
                            </span>
                        </div>
                        <p class="aui-error" x-show="errors.value_json" x-text="errors.value_json?.[0]"></p>
                    </div>

                    <div class="md:col-span-12" x-show="canEditField('value_text') && isValueFieldVisible('Text')" x-cloak>
                        <div class="mb-1 flex items-center gap-2">
                            <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="value_text" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_value_text" title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                            <label for="{{ $modalIdPrefix }}_value_text" class="aui-label mb-0">{{ ucfirst(__('PkgGapp::eMetadatum.value_text')) }}</label>
                        </div>
                        <textarea id="{{ $modalIdPrefix }}_value_text" name="value_text" rows="4" class="aui-textarea richText" :class="{ 'aui-input-error': errors.value_text }" :readonly="isReadOnly('value_text')" :disabled="isLocked('value_text')" x-model="form.value_text" @input="markBulkField('value_text')"></textarea>
                        <p class="aui-error" x-show="errors.value_text" x-text="errors.value_text?.[0]"></p>
                    </div>

                    <div class="md:col-span-12" x-show="isValueFieldVisible('Object')" x-cloak>
                        <label for="{{ $modalIdPrefix }}_value_object" class="aui-label">{{ ucfirst(__('PkgGapp::eMetadatum.value_object')) }}</label>
                        <textarea id="{{ $modalIdPrefix }}_value_object" name="value_text" rows="4" class="aui-textarea font-mono" x-model="form.value_text" @input="markBulkField('value_text')"></textarea>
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
@endsection
