{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'ficheIaDirective';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'ficheIaDirective',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgGapp::ficheIaDirective.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgGapp::ficheIaDirective.singular'),
        'bulkTitlePrefix' => __('PkgGapp::ficheIaDirective.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'ficheIaDirective_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'gapp_entity_id' => '',
            'scope' => 'entity',
            'target_key' => '',
            'type_demande' => 'mixte',
            'statut' => 'en_attente_ia',
            'demande_concepteur' => '',
            'contexte_snapshot' => '',
            'reponse_ia' => '',
        ],
        'urls' => [
            'store' => route('ficheIaDirectives.store'),
            'update' => route('ficheIaDirectives.update', ['ficheIaDirective' => ':id']),
            'show' => route('ficheIaDirectives.show', ['ficheIaDirective' => ':id']),
            'bulkUpdate' => route('ficheIaDirectives.bulkUpdate'),
            'dataCalcul' => route('ficheIaDirectives.dataCalcul'),
        ],
    ];
@endphp

@section('ficheIaDirective-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgGapp::ficheIaDirective.singular')"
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

            @includeIf('PkgGapp::ficheIaDirective.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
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
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.gapp_entity_id'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.gapp_entity_id')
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
                            <span>{{ ucfirst(__('PkgGapp::ficheIaDirective.scope')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.scope'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.scope')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_scope"
                        name="scope"
                        :required="true"
                        :placeholder="__('PkgGapp::ficheIaDirective.scope')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.scope" x-text="errors.scope?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgGapp::ficheIaDirective.target_key')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.target_key'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.target_key')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_target_key"
                        name="target_key"
                        :required="false"
                        :placeholder="'Attribut ou relation cible (optionnel)'"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.target_key" x-text="errors.target_key?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('type_demande')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="type_demande"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_type_demande"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_type_demande" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::ficheIaDirective.type_demande')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.type_demande'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.type_demande')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_type_demande"
                        name="type_demande"
                        :required="true"
                        :placeholder="__('PkgGapp::ficheIaDirective.type_demande')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.type_demande" x-text="errors.type_demande?.[0]"></p>
                </div>


                <div class="md:col-span-4" x-show="canEditField('statut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="statut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_statut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_statut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::ficheIaDirective.statut')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.statut'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.statut')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_statut"
                        name="statut"
                        :required="false"
                        :placeholder="__('PkgGapp::ficheIaDirective.statut')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.statut" x-text="errors.statut?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('demande_concepteur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="demande_concepteur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_demande_concepteur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_demande_concepteur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::ficheIaDirective.demande_concepteur')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.demande_concepteur'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.demande_concepteur')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_demande_concepteur"
                        name="demande_concepteur"
                        :richtext="false"
                        :required="true"
                        placeholder="Décrivez les directives ou personnalisations CRUD attendues..."
                    />

                    @endif
                    <p class="aui-error" x-show="errors.demande_concepteur" x-text="errors.demande_concepteur?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('contexte_snapshot')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="contexte_snapshot"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_contexte_snapshot"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_contexte_snapshot" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::ficheIaDirective.contexte_snapshot')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.contexte_snapshot'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.contexte_snapshot')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_contexte_snapshot"
                        name="contexte_snapshot"
                        :richtext="false"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.contexte_snapshot" x-text="errors.contexte_snapshot?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('reponse_ia')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="reponse_ia"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_reponse_ia"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_reponse_ia" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgGapp::ficheIaDirective.reponse_ia')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgGapp::ficheIaDirective.custom.fields.reponse_ia'))
                        @include('PkgGapp::ficheIaDirective.custom.fields.reponse_ia')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_reponse_ia"
                        name="reponse_ia"
                        :richtext="false"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.reponse_ia" x-text="errors.reponse_ia?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgGapp::ficheIaDirective.custom.slots.form_bottom')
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
            unset($this->sections['ficheIaDirective-form']);
        }, $__env, $__env))();
    }
@endphp
