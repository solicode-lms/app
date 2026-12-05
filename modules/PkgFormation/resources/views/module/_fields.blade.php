{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'module';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'module',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgFormation::module.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgFormation::module.singular'),
        'bulkTitlePrefix' => __('PkgFormation::module.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'module_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'code' => '',
            'nom' => '',
            'description' => '',
            'masse_horaire' => '',
            'filiere_id' => '',
            'isHaveUa' => false,
        ],
        'urls' => [
            'store' => route('modules.store'),
            'update' => route('modules.update', ['module' => ':id']),
            'show' => route('modules.show', ['module' => ':id']),
            'bulkUpdate' => route('modules.bulkUpdate'),
            'dataCalcul' => route('modules.dataCalcul'),
        ],
    ];
@endphp

@section('module-form')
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
                            {{ ucfirst(__('PkgFormation::module.code')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_code"
                            name="code"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.code }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::module.code') }}"
                            x-model="form.code"
                            @input="markBulkField('code')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.code" x-text="errors.code?.[0]"></div>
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
                            {{ ucfirst(__('PkgFormation::module.nom')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_nom"
                            name="nom"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.nom }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::module.nom') }}"
                            x-model="form.nom"
                            @input="markBulkField('nom')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.nom" x-text="errors.nom?.[0]"></div>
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
                            {{ ucfirst(__('PkgFormation::module.description')) }}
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



                    <div class="form-group col-12 col-md-6" x-show="canEditField('masse_horaire')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="masse_horaire"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_masse_horaire"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_masse_horaire">
                            {{ ucfirst(__('PkgFormation::module.masse_horaire')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_masse_horaire"
                            name="masse_horaire"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.masse_horaire }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('PkgFormation::module.masse_horaire') }}"
                            x-model="form.masse_horaire"
                            @input="markBulkField('masse_horaire')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.masse_horaire" x-text="errors.masse_horaire?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('filiere_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('filiere_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="filiere_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_filiere_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_filiere_id">
                            {{ ucfirst(__('PkgFormation::filiere.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_filiere_id"
                            name="filiere_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.filiere_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('filiere_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($filieres ?? collect()) as $filiere)
                                <option value="{{ $filiere->id }}">
                                    {{ $filiere }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.filiere_id" x-text="errors.filiere_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('isHaveUa')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="isHaveUa"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_isHaveUa"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_isHaveUa">
                            {{ ucfirst(__('PkgFormation::module.isHaveUa')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                id="{{ $modalIdPrefix }}_isHaveUa"
                                name="isHaveUa"
                                x-model="form.isHaveUa"
                                @change="markBulkField('isHaveUa')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_isHaveUa" x-text="form.isHaveUa ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.isHaveUa" x-text="errors.isHaveUa?.[0]"></div>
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
