@extends('PkgWidgets::widgetUtilisateur._fields')

@php
    $channel = $channel ?? 'widgetUtilisateur';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'widgetUtilisateur',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgWidgets::widgetUtilisateur.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgWidgets::widgetUtilisateur.singular'),
        'bulkTitlePrefix' => __('PkgWidgets::widgetUtilisateur.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'widgetUtilisateur_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => 1,
            'user_id' => '',
            'widget_id' => '',
            'titre' => '',
            'sous_titre' => '',
            'visible' => true,
        ],
        'urls' => [
            'store' => route('widgetUtilisateurs.store'),
            'update' => route('widgetUtilisateurs.update', ['widgetUtilisateur' => ':id']),
            'show' => route('widgetUtilisateurs.show', ['widgetUtilisateur' => ':id']),
            'bulkUpdate' => route('widgetUtilisateurs.bulkUpdate'),
            'dataCalcul' => route('widgetUtilisateurs.dataCalcul'),
        ],
    ];
@endphp

@section('widgetUtilisateur-form')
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
                    <div class="form-group col-12 col-md-4" x-show="canEditField('ordre')">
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
                            {{ ucfirst(__('PkgWidgets::widgetUtilisateur.ordre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_ordre"
                            name="ordre"
                            type="number"
                            class="form-control"
                            :class="{ 'is-invalid': errors.ordre }"
                            placeholder="{{ __('PkgWidgets::widgetUtilisateur.ordre') }}"
                            x-model="form.ordre"
                            @input="markBulkField('ordre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.ordre" x-text="errors.ordre?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('user_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('user_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="user_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_user_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_user_id">
                            {{ ucfirst(__('PkgAutorisation::user.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_user_id"
                            name="user_id"
                            class="form-control select2"
                            :class="{ 'is-invalid': errors.user_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('user_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($users ?? collect()) as $user)
                                <option value="{{ $user->id }}">{{ $user }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.user_id" x-text="errors.user_id?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-4" x-show="canEditField('widget_id')">
                        <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('widget_id')" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="widget_id"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_widget_id"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_widget_id">
                            {{ ucfirst(__('PkgWidgets::widget.singular')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <select
                            id="{{ $modalIdPrefix }}_widget_id"
                            name="widget_id"
                            class="form-control select2 select2Color"
                            :class="{ 'is-invalid': errors.widget_id }"
                            :required="mode !== 'bulk'"
                            data-calcul="true"
                            :disabled="isLocked('widget_id')"
                        >
                            <option value="">{{ __('Sélectionnez une option') }}</option>
                            @foreach(($widgets ?? collect()) as $widget)
                                <option value="{{ $widget->id }}" data-color="{{ $widget->sysColor?->hex }}">
                                    {{ $widget }}
                                </option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback d-block" x-show="errors.widget_id" x-text="errors.widget_id?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-5" x-show="canEditField('titre')">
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
                            {{ ucfirst(__('PkgWidgets::widgetUtilisateur.titre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_titre"
                            name="titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.titre }"
                            placeholder="{{ __('PkgWidgets::widgetUtilisateur.titre') }}"
                            x-model="form.titre"
                            @input="markBulkField('titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.titre" x-text="errors.titre?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-5" x-show="canEditField('sous_titre')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="sous_titre"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_sous_titre"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_sous_titre">
                            {{ ucfirst(__('PkgWidgets::widgetUtilisateur.sous_titre')) }}
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_sous_titre"
                            name="sous_titre"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.sous_titre }"
                            placeholder="{{ __('PkgWidgets::widgetUtilisateur.sous_titre') }}"
                            x-model="form.sous_titre"
                            @input="markBulkField('sous_titre')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.sous_titre" x-text="errors.sous_titre?.[0]"></div>
                    </div>

                    <div class="form-group col-12 col-md-2" x-show="canEditField('visible')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="visible"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_visible"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_visible">
                            {{ ucfirst(__('PkgWidgets::widgetUtilisateur.visible')) }}
                        </label>
                        <div class="custom-control custom-switch mt-2">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                id="{{ $modalIdPrefix }}_visible"
                                name="visible"
                                x-model="form.visible"
                                @change="markBulkField('visible')"
                            >
                            <label class="custom-control-label" for="{{ $modalIdPrefix }}_visible" x-text="form.visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                        </div>
                        <div class="invalid-feedback d-block" x-show="errors.visible" x-text="errors.visible?.[0]"></div>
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
@endsection
