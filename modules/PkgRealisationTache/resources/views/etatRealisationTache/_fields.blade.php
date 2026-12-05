{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'etatRealisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'etatRealisationTache',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::etatRealisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::etatRealisationTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::etatRealisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'etatRealisationTache_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'nom' => '',
            'workflow_tache_id' => '',
            'sys_color_id' => '',
            'is_editable_only_by_formateur' => false,
            'formateur_id' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('etatRealisationTaches.store'),
            'update' => route('etatRealisationTaches.update', ['etatRealisationTache' => ':id']),
            'show' => route('etatRealisationTaches.show', ['etatRealisationTache' => ':id']),
            'bulkUpdate' => route('etatRealisationTaches.bulkUpdate'),
            'dataCalcul' => route('etatRealisationTaches.dataCalcul'),
        ],
    ];
@endphp

@section('etatRealisationTache-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        <form id="{{ $modalIdPrefix }}-form"
              class="crud-form custom-form"
              @submit.prevent="submit()"
              novalidate>
            <div class="px-1 pt-1 pb-2">
                <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

                <div class="alert alert-light border py-2 px-3 small mb-3" x-show="mode === 'bulk'" x-cloak>
                    <i class="fas fa-info-circle text-info mr-1"></i>
                    {{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}
                </div>

                <div class="row">
                    <div class="form-group col-12 col-md-6" x-show="canEditField('ordre')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="ordre"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_ordre"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_ordre">
                            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.ordre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgRealisationTache::etatRealisationTache.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('nom')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="nom"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_nom"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_nom">
                            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.nom')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_nom"
                            name="nom"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.nom }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgRealisationTache::etatRealisationTache.nom') }}"
                            x-model="form.nom"
                            @input="markBulkField('nom')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.nom" x-text="errors.nom?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('workflow_tache_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('workflow_tache_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="workflow_tache_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_workflow_tache_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_workflow_tache_id">
                            {{ ucfirst(__('PkgRealisationTache::workflowTache.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_workflow_tache_id"
                            name="workflow_tache_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.workflow_tache_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('workflow_tache_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($workflowTaches ?? collect()) as $workflowTache)
                                <option value="{{ $workflowTache->id }}" data-color="{{ $workflowTache->sysColor?->hex }}">
                                    {{ $workflowTache }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.workflow_tache_id" x-text="errors.workflow_tache_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('sys_color_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('sys_color_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="sys_color_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_sys_color_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_sys_color_id">
                            {{ ucfirst(__('Core::sysColor.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_sys_color_id"
                            name="sys_color_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.sys_color_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('sys_color_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($sysColors ?? collect()) as $sysColor)
                                <option value="{{ $sysColor->id }}" data-color="{{ $sysColor->hex }}">
                                    {{ $sysColor }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.sys_color_id" x-text="errors.sys_color_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('is_editable_only_by_formateur')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="is_editable_only_by_formateur"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_is_editable_only_by_formateur"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_is_editable_only_by_formateur">
                            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.is_editable_only_by_formateur')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                id="{{ $modalIdPrefix }}_is_editable_only_by_formateur"
                                name="is_editable_only_by_formateur"
                                x-model="form.is_editable_only_by_formateur"
                                @change="markBulkField('is_editable_only_by_formateur')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_editable_only_by_formateur" x-text="form.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_editable_only_by_formateur" x-text="errors.is_editable_only_by_formateur?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('formateur_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('formateur_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="formateur_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_formateur_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_formateur_id">
                            {{ ucfirst(__('PkgFormation::formateur.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_formateur_id"
                            name="formateur_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.formateur_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('formateur_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($formateurs ?? collect()) as $formateur)
                                <option value="{{ $formateur->id }}">
                                    {{ $formateur }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.formateur_id" x-text="errors.formateur_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-12" x-show="canEditField('description')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="description"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_description"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_description">
                            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.description')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_description"
                            name="description"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.description }"
                            x-model="form.description"
                            @input="markBulkField('description')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.description" x-text="errors.description?.[0]"></div>
                    </div>




                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()" :disabled="submitting">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="submit" class="btn btn-info ml-2" :disabled="submitting">
                    <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                    <i class="fas fa-save mr-1" x-show="!submitting"></i>
                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@show
