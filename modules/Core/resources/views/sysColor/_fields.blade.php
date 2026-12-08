{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'sysColor';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'sysColor',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'sysColor.etatRealisationTaches',
                'foreignKey' => 'sys_color_id',
                'tab' => 'etatRealisationTaches',
            ],
            [
                'channel' => 'sysColor.widgets',
                'foreignKey' => 'sys_color_id',
                'tab' => 'widgets',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('Core::sysColor.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('Core::sysColor.singular'),
        'bulkTitlePrefix' => __('Core::sysColor.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'sysColor_ids',
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'name' => '',
            'hex' => '',
        ],
        'urls' => [
            'store' => route('sysColors.store'),
            'update' => route('sysColors.update', ['sysColor' => ':id']),
            'show' => route('sysColors.show', ['sysColor' => ':id']),
            'bulkUpdate' => route('sysColors.bulkUpdate'),
            'dataCalcul' => route('sysColors.dataCalcul'),
        ],
    ];
@endphp

@section('sysColor-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-palette mr-1"></i> {{ __('Core::sysColor.singular') }}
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
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'widgets' }"
                   @click.prevent="activeTab = 'widgets'">
                    <i class="fas fa-chart-bar mr-1"></i> {{ __('PkgWidgets::widget.plural') }}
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
                    <div class="form-group col-12 col-md-6" x-show="canEditField('name')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="name"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_name"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_name">
                            {{ ucfirst(__('Core::sysColor.name')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_name"
                            name="name"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.name }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('Core::sysColor.name') }}"
                            x-model="form.name"
                            @input="markBulkField('name')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.name" x-text="errors.name?.[0]"></div>
                    </div>



                    <div class="form-group col-12 col-md-6" x-show="canEditField('hex')">
                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                            <input
                                type="checkbox"
                                class="check-input"
                                value="hex"
                                x-model="bulkFields"
                                id="{{ $modalIdPrefix }}_bulk_field_hex"
                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                            >
                        </div>
                        <label for="{{ $modalIdPrefix }}_hex">
                            {{ ucfirst(__('Core::sysColor.hex')) }}
                            <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                        </label>
                        <input
                            id="{{ $modalIdPrefix }}_hex"
                            name="hex"
                            type="text"
                            class="form-control"
                            :class="{ 'is-invalid': errors.hex }"
                            :required="mode !== 'bulk'"
                            placeholder="{{ __('Core::sysColor.hex') }}"
                            x-model="form.hex"
                            @input="markBulkField('hex')"
                        >
                        <div class="invalid-feedback d-block" x-show="errors.hex" x-text="errors.hex?.[0]"></div>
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

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'etatRealisationTaches'" x-cloak>
            @include('PkgRealisationTache::etatRealisationTache._index', [
                'isMany' => true,
                'channel' => 'sysColor.etatRealisationTaches',
                'modalIdPrefix' => 'sysColor-etatRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['sys_color_id'],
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
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'widgets'" x-cloak>
            @include('PkgWidgets::widget._index', [
                'isMany' => true,
                'channel' => 'sysColor.widgets',
                'modalIdPrefix' => 'sysColor-widgets',
                'includeModals' => false,
                'lockedFields' => ['sys_color_id'],
                'sysColors' => $sysColors ?? collect(),
                'roles' => $roles ?? collect(),
                'widgetPermissions' => $widgetPermissions ?? ($permissions ?? []),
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
