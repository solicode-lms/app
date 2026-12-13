{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'alignementUa';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'alignementUa',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::alignementUa.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::alignementUa.singular'),
        'bulkTitlePrefix' => __('PkgSessions::alignementUa.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'alignementUa_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'unite_apprentissage_id' => '',
            'session_formation_id' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('alignementUas.store'),
            'update' => route('alignementUas.update', ['alignementUa' => ':id']),
            'show' => route('alignementUas.show', ['alignementUa' => ':id']),
            'bulkUpdate' => route('alignementUas.bulkUpdate'),
            'dataCalcul' => route('alignementUas.dataCalcul'),
        ],
    ];
@endphp

@section('alignementUa-form')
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
                            {{ ucfirst(__('PkgSessions::alignementUa.ordre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre }"
                            placeholder="{{ __('PkgSessions::alignementUa.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('unite_apprentissage_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('unite_apprentissage_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="unite_apprentissage_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_unite_apprentissage_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_unite_apprentissage_id">
                            {{ ucfirst(__('PkgCompetences::uniteApprentissage.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_unite_apprentissage_id"
                            name="unite_apprentissage_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.unite_apprentissage_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('unite_apprentissage_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($uniteApprentissages ?? collect()) as $uniteApprentissage)
                                <option value="{{ $uniteApprentissage->id }}">
                                    {{ $uniteApprentissage }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.unite_apprentissage_id" x-text="errors.unite_apprentissage_id?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('session_formation_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('session_formation_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="session_formation_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_session_formation_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_session_formation_id">
                            {{ ucfirst(__('PkgSessions::sessionFormation.singular')) }}
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_session_formation_id"
                            name="session_formation_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.session_formation_id }"
                            :disabled="isLocked('session_formation_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($sessionFormations ?? collect()) as $sessionFormation)
                                <option value="{{ $sessionFormation->id }}">
                                    {{ $sessionFormation }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.session_formation_id" x-text="errors.session_formation_id?.[0]"></div>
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
                            {{ ucfirst(__('PkgSessions::alignementUa.description')) }}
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
