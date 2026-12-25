{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'workflowTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'workflowTache',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'workflowTache.etatRealisationTaches',
                'foreignKey' => 'workflow_tache_id',
                'tab' => 'etatRealisationTaches',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::workflowTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::workflowTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::workflowTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'workflowTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'code' => '',
            'titre' => '',
            'description' => '',
            'is_editable_only_by_formateur' => false,
            'sys_color_id' => '',
        ],
        'urls' => [
            'store' => route('workflowTaches.store'),
            'update' => route('workflowTaches.update', ['workflowTache' => ':id']),
            'show' => route('workflowTaches.show', ['workflowTache' => ':id']),
            'bulkUpdate' => route('workflowTaches.bulkUpdate'),
            'dataCalcul' => route('workflowTaches.dataCalcul'),
        ],
    ];
@endphp

@section('workflowTache-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-check-square mr-1"></i> {{ __('PkgRealisationTache::workflowTache.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'etatRealisationTaches' }"
                   @click.prevent="activeTab = 'etatRealisationTaches'">
                    <i class="fas fa-check mr-1"></i> {{ __('PkgRealisationTache::etatRealisationTache.plural') }}
                </a>
            </li>
        </ul>

        <div x-show="activeTab === 'main'">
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
                            {{ ucfirst(__('PkgRealisationTache::workflowTache.ordre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre, 'bg-light': isReadOnly('ordre') }"
                            :readonly="isReadOnly('ordre')"
                            :disabled="isLocked('ordre')"
                            placeholder="{{ __('PkgRealisationTache::workflowTache.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('code')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="code"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_code"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_code">
                            {{ ucfirst(__('PkgRealisationTache::workflowTache.code')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_code"
                            name="code"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.code, 'bg-light': isReadOnly('code') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('code')"
                            :disabled="isLocked('code')"
                            placeholder="{{ __('PkgRealisationTache::workflowTache.code') }}"
                            x-model="form.code"
                            @input="markBulkField('code')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.code" x-text="errors.code?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('titre')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="titre"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_titre"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_titre">
                            {{ ucfirst(__('PkgRealisationTache::workflowTache.titre')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre"
                            name="titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre, 'bg-light': isReadOnly('titre') }"
                            :required="mode !== 'bulk'"
                            :readonly="isReadOnly('titre')"
                            :disabled="isLocked('titre')"
                            placeholder="{{ __('PkgRealisationTache::workflowTache.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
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
                            {{ ucfirst(__('PkgRealisationTache::workflowTache.description')) }}
                        </label>
                        <textarea
                            id="{{ $modalIdPrefix }}_description"
                            name="description"
                            rows="4"
                            class="form-control richText"
                            :class="{ 'is-invalid': errors.description, 'bg-light': isReadOnly('description') }"
                            :readonly="isReadOnly('description')"
                            :disabled="isLocked('description')"
                            x-model="form.description"
                            @input="markBulkField('description')"
                        ></textarea>
                        <div class="invalid-feedback d-block" x-show="errors.description" x-text="errors.description?.[0]"></div>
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
                            {{ ucfirst(__('PkgRealisationTache::workflowTache.is_editable_only_by_formateur')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                :class="{ 'bg-light': isReadOnly('is_editable_only_by_formateur') }"
                                id="{{ $modalIdPrefix }}_is_editable_only_by_formateur"
                                name="is_editable_only_by_formateur"
                                :disabled="isLocked('is_editable_only_by_formateur') || isReadOnly('is_editable_only_by_formateur')"
                                x-model="form.is_editable_only_by_formateur"
                                @change="markBulkField('is_editable_only_by_formateur')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_editable_only_by_formateur" x-text="form.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.is_editable_only_by_formateur" x-text="errors.is_editable_only_by_formateur?.[0]"></div>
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
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_sys_color_id"
                            name="sys_color_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.sys_color_id, 'bg-light': isReadOnly('sys_color_id') }"
                            :disabled="isLocked('sys_color_id') || isReadOnly('sys_color_id')"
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




                </div>
            </div>

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                <button type="button" class="btn btn-default" @click="close()">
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

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'etatRealisationTaches'" x-cloak>
            @include('PkgRealisationTache::etatRealisationTache._index', [
                'isMany' => true,
                'channel' => 'workflowTache.etatRealisationTaches',
                'modalIdPrefix' => 'workflowTache-etatRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['workflow_tache_id'],
                'workflowTaches' => $workflowTaches ?? collect(),
                'sysColors' => $sysColors ?? collect(),
                'formateurs' => $formateurs ?? collect(),
                'etatRealisationTachePermissions' => $etatRealisationTachePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['workflowTache-form']);
        }, $__env, $__env))();
    }
@endphp
