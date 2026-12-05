{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'widgetUtilisateur';
    $modalIdPrefix = $modalIdPrefix ?? \Illuminate\Support\Str::slug($channel, '-');
    $lockedFields = $lockedFields ?? [];
    $widgets = $widgets ?? collect();
    $users = $users ?? collect();

    $formConfig = [
        'entity' => 'widgetUtilisateur',
        'channel' => $channel,
        'modalSelector' => '#' . $modalIdPrefix . '-form-modal',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'urls' => [
            'create' => route('widgetUtilisateurs.create'),
            'store' => route('widgetUtilisateurs.store'),
            'edit' => route('widgetUtilisateurs.edit', ['widgetUtilisateur' => ':id']),
            'update' => route('widgetUtilisateurs.update', ['widgetUtilisateur' => ':id']),
            'bulkUpdate' => route('widgetUtilisateurs.bulkUpdate'),
            'dataCalcul' => route('widgetUtilisateurs.dataCalcul'),
        ],
    ];
@endphp

@section('widgetUtilisateur-fields')
<div id="{{ $modalIdPrefix }}-form-modal"
     class="iziModal"
     data-gapp-modal="form"
     data-entity="widgetUtilisateur"
     data-channel="{{ $channel }}">
    <div id="{{ $modalIdPrefix }}-form-container" x-data="entityFormModal(@js($formConfig))">
        <script type="application/json" data-gapp-form-config>@json($formConfig)</script>

        <form @submit.prevent="submit()" class="crud-form p-3" novalidate>
            <div x-show="loading" x-cloak class="text-center py-4">
                <i class="fas fa-spinner fa-spin fa-2x text-info"></i>
            </div>

            <div x-show="!loading" class="row">
                <div class="form-group col-12 col-md-4">
                    <label>{{ __('PkgWidgets::widgetUtilisateur.ordre') }}</label>
                    <input type="number" class="form-control" x-model="form.ordre" :disabled="isLocked('ordre')">
                </div>

                <div class="form-group col-12 col-md-4">
                    <label>{{ __('PkgWidgets::widget.singular') }}</label>
                    <select class="form-control select2"
                            data-gapp-field="widget_id"
                            :disabled="isLocked('widget_id') || !canEditField('widget_id')">
                        <option value=""></option>
                        @foreach($widgets as $w)
                            <option value="{{ $w->id }}">{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-12 col-md-4 d-flex align-items-center pt-3">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="{{ $modalIdPrefix }}-visible" x-model="form.visible">
                        <label class="custom-control-label" for="{{ $modalIdPrefix }}-visible">
                            {{ __('PkgWidgets::widgetUtilisateur.visible') }}
                        </label>
                    </div>
                </div>

                <div class="form-group col-12 col-md-6">
                    <label>{{ __('PkgWidgets::widgetUtilisateur.titre') }}</label>
                    <input type="text" class="form-control" x-model="form.titre" :disabled="isLocked('titre')">
                </div>

                <div class="form-group col-12 col-md-6">
                    <label>{{ __('PkgWidgets::widgetUtilisateur.sous_titre') }}</label>
                    <input type="text" class="form-control" x-model="form.sous_titre" :disabled="isLocked('sous_titre')">
                </div>
            </div>

            <div class="card-footer bg-transparent px-0 pb-0 d-flex justify-content-end">
                <button type="button" class="btn btn-default mr-2" @click="close()">{{ __('Core::msg.cancel') }}</button>
                <button type="submit" class="btn btn-info" :disabled="saving">
                    <i class="fas fa-save mr-1"></i> {{ __('Core::msg.save') }}
                </button>
            </div>
        </form>
    </div>
</div>
@show
