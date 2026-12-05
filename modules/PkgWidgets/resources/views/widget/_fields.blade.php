{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'widget';
    $modalIdPrefix = $modalIdPrefix ?? \Illuminate\Support\Str::slug($channel, '-');
    $lockedFields = $lockedFields ?? [];
    $typeOptions = $typeOptions ?? \Modules\PkgWidgets\Enums\WidgetTypeEnum::options();
    $sectionOptions = $sectionOptions ?? \Modules\PkgWidgets\Enums\WidgetSectionEnum::options();
    $sysColors = $sysColors ?? collect();
    $sysModels = $sysModels ?? collect();
    $roles = $roles ?? collect();

    $formConfig = [
        'entity' => 'widget',
        'channel' => $channel,
        'modalSelector' => '#' . $modalIdPrefix . '-form-modal',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'urls' => [
            'create' => route('widgets.create'),
            'store' => route('widgets.store'),
            'edit' => route('widgets.edit', ['widget' => ':id']),
            'update' => route('widgets.update', ['widget' => ':id']),
            'bulkUpdate' => route('widgets.bulkUpdate'),
            'dataCalcul' => route('widgets.dataCalcul'),
        ],
    ];
@endphp

@section('widget-fields')
<div id="{{ $modalIdPrefix }}-form-modal"
     class="iziModal"
     data-gapp-modal="form"
     data-entity="widget"
     data-channel="{{ $channel }}">
    <div id="{{ $modalIdPrefix }}-form-container" x-data="entityFormModal(@js($formConfig))">
        <script type="application/json" data-gapp-form-config>@json($formConfig)</script>

        <form @submit.prevent="submit()" class="crud-form p-3" novalidate>
            <div x-show="loading" x-cloak class="text-center py-4">
                <i class="fas fa-spinner fa-spin fa-2x text-info"></i>
            </div>

            <div x-show="!loading" class="row">
                <div class="form-group col-12 col-md-4">
                    <label>{{ __('PkgWidgets::widget.ordre') }}</label>
                    <input type="number" class="form-control" x-model="form.ordre" :disabled="isLocked('ordre')">
                </div>

                <div class="form-group col-12 col-md-4">
                    <label>{{ __('PkgWidgets::widget.reference') }}</label>
                    <input type="text" class="form-control" x-model="form.reference" :disabled="isLocked('reference')">
                </div>

                <div class="form-group col-12 col-md-4">
                    <label>{{ __('PkgWidgets::widget.icon') }}</label>
                    <input type="text" class="form-control" x-model="form.icon" :disabled="isLocked('icon')">
                </div>

                <div class="form-group col-12 col-md-6">
                    <label>{{ __('PkgWidgets::widget.name') }} <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" :class="{ 'is-invalid': errors.name }" x-model="form.name">
                    <div class="invalid-feedback" x-text="errors.name?.[0]"></div>
                </div>

                <div class="form-group col-12 col-md-6">
                    <label>{{ __('PkgWidgets::widget.label') }}</label>
                    <input type="text" class="form-control" x-model="form.label">
                </div>

                <div class="form-group col-12 col-md-4">
                    <label>{{ __('PkgWidgets::widget.type') }} <span class="text-danger">*</span></label>
                    <select class="form-control" x-model="form.type">
                        @foreach($typeOptions as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-12 col-md-4">
                    <label>{{ __('PkgWidgets::widget.section') }}</label>
                    <select class="form-control" x-model="form.section">
                        <option value="">{{ __('Aucune') }}</option>
                        @foreach($sectionOptions as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-12 col-md-4">
                    <label>{{ __('Core::sysColor.singular') }}</label>
                    <select class="form-control select2 select2Color"
                            data-gapp-field="sys_color_id"
                            data-placeholder="{{ __('Core::sysColor.singular') }}">
                        <option value=""></option>
                        @foreach($sysColors as $color)
                            <option value="{{ $color->id }}" data-color="{{ $color->hex }}">{{ $color->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-12 col-md-6">
                    <label>{{ __('PkgAutorisation::role.plural') }}</label>
                    <select class="form-control select2"
                            multiple
                            data-gapp-field="roles"
                            data-placeholder="{{ __('PkgAutorisation::role.plural') }}">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-12 col-md-6 d-flex align-items-center pt-3">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="{{ $modalIdPrefix }}-default-visible" x-model="form.is_default_visible">
                        <label class="custom-control-label" for="{{ $modalIdPrefix }}-default-visible">
                            {{ __('PkgWidgets::widget.is_default_visible') }}
                        </label>
                    </div>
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
