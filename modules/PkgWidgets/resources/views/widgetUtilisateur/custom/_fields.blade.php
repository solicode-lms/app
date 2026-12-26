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
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => 1,
            'user_id' => '',
            'widget_id' => '',
            'titre' => '',
            'sous_titre' => '',
            'visible' => true,
            'is_expanded' => false,
            'parametres' => '',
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
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgWidgets::widgetUtilisateur.singular')"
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
                <div class="md:col-span-4" x-show="canEditField('ordre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="ordre" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_ordre">
                        <label for="{{ $modalIdPrefix }}_ordre" class="aui-label mb-0">{{ ucfirst(__('PkgWidgets::widgetUtilisateur.ordre')) }}</label>
                    </div>
                    <input id="{{ $modalIdPrefix }}_ordre"
                           name="ordre"
                           type="number"
                           class="aui-input aui-tabular"
                           :class="{ 'aui-input-error': errors.ordre }"
                           placeholder="{{ __('PkgWidgets::widgetUtilisateur.ordre') }}"
                           x-model="form.ordre"
                           @input="markBulkField('ordre')">
                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>

                <div class="md:col-span-4" x-show="canEditField('user_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk' && !isLocked('user_id')" x-cloak type="checkbox" class="aui-checkbox" value="user_id" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_user_id">
                        <label for="{{ $modalIdPrefix }}_user_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select id="{{ $modalIdPrefix }}_user_id"
                            name="user_id"
                            class="aui-select select2"
                            :class="{ 'aui-input-error': errors.user_id }"
                            :required="mode !== 'bulk'"
                            :disabled="isLocked('user_id')">
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($users ?? collect()) as $user)
                            <option value="{{ $user->id }}">{{ $user }}</option>
                        @endforeach
                    </select>
                    <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                </div>

                <div class="md:col-span-4" x-show="canEditField('widget_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk' && !isLocked('widget_id')" x-cloak type="checkbox" class="aui-checkbox" value="widget_id" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_widget_id">
                        <label for="{{ $modalIdPrefix }}_widget_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgWidgets::widget.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select id="{{ $modalIdPrefix }}_widget_id"
                            name="widget_id"
                            class="aui-select select2 select2Color"
                            :class="{ 'aui-input-error': errors.widget_id }"
                            :required="mode !== 'bulk'"
                            data-calcul="true"
                            :disabled="isLocked('widget_id')">
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($widgets ?? collect()) as $widget)
                            <option value="{{ $widget->id }}" data-color="{{ $widget->sysColor?->hex }}">{{ $widget }}</option>
                        @endforeach
                    </select>
                    <p class="aui-error" x-show="errors.widget_id" x-text="errors.widget_id?.[0]"></p>
                </div>

                <div class="md:col-span-5" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="titre" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_titre">
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">{{ ucfirst(__('PkgWidgets::widgetUtilisateur.titre')) }}</label>
                    </div>
                    <input id="{{ $modalIdPrefix }}_titre"
                           name="titre"
                           type="text"
                           class="aui-input"
                           :class="{ 'aui-input-error': errors.titre }"
                           placeholder="{{ __('PkgWidgets::widgetUtilisateur.titre') }}"
                           x-model="form.titre"
                           @input="markBulkField('titre')">
                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
                </div>

                <div class="md:col-span-5" x-show="canEditField('sous_titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="sous_titre" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_sous_titre">
                        <label for="{{ $modalIdPrefix }}_sous_titre" class="aui-label mb-0">{{ ucfirst(__('PkgWidgets::widgetUtilisateur.sous_titre')) }}</label>
                    </div>
                    <input id="{{ $modalIdPrefix }}_sous_titre"
                           name="sous_titre"
                           type="text"
                           class="aui-input"
                           :class="{ 'aui-input-error': errors.sous_titre }"
                           placeholder="{{ __('PkgWidgets::widgetUtilisateur.sous_titre') }}"
                           x-model="form.sous_titre"
                           @input="markBulkField('sous_titre')">
                    <p class="aui-error" x-show="errors.sous_titre" x-text="errors.sous_titre?.[0]"></p>
                </div>

                <div class="md:col-span-2" x-show="canEditField('visible')">
                    <div class="mb-1 flex items-center gap-2">
                        <input x-show="mode === 'bulk'" x-cloak type="checkbox" class="aui-checkbox" value="visible" x-model="bulkFields" id="{{ $modalIdPrefix }}_bulk_field_visible">
                        <label for="{{ $modalIdPrefix }}_visible" class="aui-label mb-0">{{ ucfirst(__('PkgWidgets::widgetUtilisateur.visible')) }}</label>
                    </div>
                    <label for="{{ $modalIdPrefix }}_visible" class="aui-switch mt-1.5">
                        <input type="checkbox" class="aui-switch-input" id="{{ $modalIdPrefix }}_visible" name="visible" x-model="form.visible" @change="markBulkField('visible')">
                        <span class="aui-switch-track"></span>
                        <span class="text-xs font-medium" style="color: var(--aui-text-secondary);" x-text="form.visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </label>
                    <p class="aui-error" x-show="errors.visible" x-text="errors.visible?.[0]"></p>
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
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()" :disabled="submitting">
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
