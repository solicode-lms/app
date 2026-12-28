{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'gappAppliedDirective';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'gappAppliedDirective',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::gappAppliedDirective.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::gappAppliedDirective.singular'),
        'bulkTitlePrefix' => __('PkgGapp::gappAppliedDirective.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'gappAppliedDirective_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'scope' => 'entity',
            'gapp_entity_id' => '',
            'target_key' => '',
            'catalogue_directive_id' => '',
            'value' => '',
        ],
        'urls' => [
            'store' => route('gappAppliedDirectives.store'),
            'update' => route('gappAppliedDirectives.update', ['gappAppliedDirective' => ':id']),
            'show' => route('gappAppliedDirectives.show', ['gappAppliedDirective' => ':id']),
            'bulkUpdate' => route('gappAppliedDirectives.bulkUpdate'),
            'dataCalcul' => route('gappAppliedDirectives.dataCalcul'),
        ],
    ];
@endphp

@section('gappAppliedDirective-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::gappAppliedDirective.singular')"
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

            @includeIf('PkgGapp::gappAppliedDirective.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-4" x-show="canEditField('scope')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="scope"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_scope"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_scope" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAppliedDirective.scope')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAppliedDirective.custom.fields.scope'))
                        @include('PkgGapp::gappAppliedDirective.custom.fields.scope')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_scope"
                        name="scope"
                        :required="true"
                        :placeholder="__('PkgGapp::gappAppliedDirective.scope')"
                        on-change="server:resolve_directive_meta"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.scope" x-text="errors.scope?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('gapp_entity_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('gapp_entity_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="gapp_entity_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_gapp_entity_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_gapp_entity_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.singular')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAppliedDirective.custom.fields.gapp_entity_id'))
                        @include('PkgGapp::gappAppliedDirective.custom.fields.gapp_entity_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_gapp_entity_id"
                        name="gapp_entity_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.gapp_entity_id }"
                        :disabled="isLocked('gapp_entity_id') || isReadOnly('gapp_entity_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($gappEntities ?? collect()) as $gappEntity)
                            <option value="{{ $gappEntity->id }}">
                                {{ $gappEntity }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.gapp_entity_id" x-text="errors.gapp_entity_id?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('target_key')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="target_key"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_target_key"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_target_key" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAppliedDirective.target_key')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAppliedDirective.custom.fields.target_key'))
                        @include('PkgGapp::gappAppliedDirective.custom.fields.target_key')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_target_key"
                        name="target_key"
                        :required="false"
                        :placeholder="'Colonne ou relation (si portée attribute/relation)'"
                        on-change="server:resolve_directive_meta"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.target_key" x-text="errors.target_key?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('catalogue_directive_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('catalogue_directive_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="catalogue_directive_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_catalogue_directive_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_catalogue_directive_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAppliedDirective.custom.fields.catalogue_directive_id'))
                        @include('PkgGapp::gappAppliedDirective.custom.fields.catalogue_directive_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_catalogue_directive_id"
                        name="catalogue_directive_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.catalogue_directive_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('catalogue_directive_id') || isReadOnly('catalogue_directive_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($catalogueDirectives ?? collect()) as $catalogueDirective)
                            <option value="{{ $catalogueDirective->id }}">
                                {{ $catalogueDirective }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.catalogue_directive_id" x-text="errors.catalogue_directive_id?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('value')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="value"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_value"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_value" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappAppliedDirective.value')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappAppliedDirective.custom.fields.value'))
                        @include('PkgGapp::gappAppliedDirective.custom.fields.value')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_value"
                        name="value"
                        :richtext="false"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.value" x-text="errors.value?.[0]"></p>
                </div>


                <div class="md:col-span-12" data-gapp-custom-block="directive_guide">
                    @includeIf('PkgGapp::gappAppliedDirective.custom.blocks.directive_guide')
                </div>

            </div>

            @includeIf('PkgGapp::gappAppliedDirective.custom.slots.form_bottom')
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
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['gappAppliedDirective-form']);
        }, $__env, $__env))();
    }
@endphp
