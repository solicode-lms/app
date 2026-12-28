{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'gappMixin';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'gappMixin',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::gappMixin.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::gappMixin.singular'),
        'bulkTitlePrefix' => __('PkgGapp::gappMixin.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'gappMixin_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'slug' => '',
            'description' => '',
            'yaml_content' => '',
        ],
        'urls' => [
            'store' => route('gappMixins.store'),
            'update' => route('gappMixins.update', ['gappMixin' => ':id']),
            'show' => route('gappMixins.show', ['gappMixin' => ':id']),
            'bulkUpdate' => route('gappMixins.bulkUpdate'),
            'dataCalcul' => route('gappMixins.dataCalcul'),
        ],
    ];
@endphp

@section('gappMixin-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::gappMixin.singular')"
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

            @includeIf('PkgGapp::gappMixin.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('slug')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="slug"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_slug"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_slug" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappMixin.slug')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappMixin.custom.fields.slug'))
                        @include('PkgGapp::gappMixin.custom.fields.slug')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_slug"
                        name="slug"
                        :required="true"
                        :placeholder="'Ex. auditable'"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.slug" x-text="errors.slug?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('description')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="description"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_description"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_description" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappMixin.description')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappMixin.custom.fields.description'))
                        @include('PkgGapp::gappMixin.custom.fields.description')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        :required="false"
                        :placeholder="'Résumé du profil réutilisable'"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('yaml_content')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="yaml_content"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_yaml_content"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_yaml_content" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::gappMixin.yaml_content')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::gappMixin.custom.fields.yaml_content'))
                        @include('PkgGapp::gappMixin.custom.fields.yaml_content')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_yaml_content"
                        name="yaml_content"
                        :richtext="false"
                        :required="true"
                        help="Contenu YAML valide (clés racine : entity, attributes, relations)."
                    />

                    @endif
                    <p class="aui-error" x-show="errors.yaml_content" x-text="errors.yaml_content?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgGapp::gappMixin.custom.slots.form_bottom')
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
            unset($this->sections['gappMixin-form']);
        }, $__env, $__env))();
    }
@endphp
