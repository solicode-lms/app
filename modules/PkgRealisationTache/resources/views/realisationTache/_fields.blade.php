{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-historiqueRealisationTache') ? [
            'channel' => $channel . '.historiqueRealisationTaches',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'historiqueRealisationTaches',
        ] : null),
        (auth()->user()?->can('index-realisationUaProjet') ? [
            'channel' => $channel . '.realisationUaProjets',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'realisationUaProjets',
        ] : null),
        (auth()->user()?->can('index-realisationUaPrototype') ? [
            'channel' => $channel . '.realisationUaPrototypes',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'realisationUaPrototypes',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::realisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::realisationTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::realisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => ['tache_id'],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'is_parallel_allowed' => false,
            'tache_id' => '',
            'etat_realisation_tache_id' => '',
            'note' => '',
            'is_live_coding' => false,
            'is_rattrapage' => false,
            'remarque_evaluateur' => '',
        ],
        'urls' => [
            'store' => route('realisationTaches.store'),
            'update' => route('realisationTaches.update', ['realisationTache' => ':id']),
            'show' => route('realisationTaches.show', ['realisationTache' => ':id']),
            'bulkUpdate' => route('realisationTaches.bulkUpdate'),
            'dataCalcul' => route('realisationTaches.dataCalcul'),
        ],
    ];
@endphp

@section('realisationTache-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgRealisationTache::realisationTache.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        @if(count($resolvedHasMany) > 0)
        <div x-show="mode === 'edit'"
             x-cloak
             class="aui-tabs shrink-0 px-5 pt-2"
             role="tablist">
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'main' }"
                    :aria-selected="(activeTab === 'main').toString()"
                    @click="activeTab = 'main'">
                <i class="fas fa-laptop-code text-xs"></i>
                <span>{{ __('PkgRealisationTache::realisationTache.singular') }}</span>
            </button>
            @can('index-historiqueRealisationTache')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'historiqueRealisationTaches' }"
                    :aria-selected="(activeTab === 'historiqueRealisationTaches').toString()"
                    @click="activeTab = 'historiqueRealisationTaches'">
                <i class="fas fa-table text-xs"></i>
                <span>{{ __('PkgRealisationTache::historiqueRealisationTache.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaProjet')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    x-show="isRealisationTacheUaTabVisible(@js($tachesMeta ?? []), form.tache_id, 'projet')"
                    :class="{ 'is-active': activeTab === 'realisationUaProjets' }"
                    :aria-selected="(activeTab === 'realisationUaProjets').toString()"
                    @click="activeTab = 'realisationUaProjets'">
                <i class="fas fa-table text-xs"></i>
                <span>{{ __('PkgApprentissage::realisationUaProjet.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaPrototype')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    x-show="isRealisationTacheUaTabVisible(@js($tachesMeta ?? []), form.tache_id, 'prototype')"
                    :class="{ 'is-active': activeTab === 'realisationUaPrototypes' }"
                    :aria-selected="(activeTab === 'realisationUaPrototypes').toString()"
                    @click="activeTab = 'realisationUaPrototypes'">
                <i class="fas fa-table text-xs"></i>
                <span>{{ __('PkgApprentissage::realisationUaPrototype.plural') }}</span>
            </button>
            @endcan
        </div>
        @endif

        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
        <div x-show="activeTab === 'main'">
        @if(view()->exists('PkgRealisationTache::realisationTache.custom.slots.form_aside'))
        <div class="grid grid-cols-1 gap-5" :class="(mode === 'edit' || mode === 'bulk') ? 'lg:grid-cols-12' : ''">
            <div :class="(mode === 'edit' || mode === 'bulk') ? 'lg:col-span-7' : ''">
        @endif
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

            @includeIf('PkgRealisationTache::realisationTache.custom.slots.form_top')

            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('Informations générales') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-12" x-show="canEditField('tache_id') && (mode !== 'edit')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('tache_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="tache_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_tache_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_tache_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgRealisationTache::realisationTache.custom.fields.tache_id'))
                        @include('PkgRealisationTache::realisationTache.custom.fields.tache_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_tache_id"
                        name="tache_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.tache_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('tache_id') || isReadOnly('tache_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($taches ?? collect()) as $tache)
                            <option value="{{ $tache->id }}">
                                {{ $tache }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.tache_id" x-text="errors.tache_id?.[0]"></p>
                </div>


                <div class="md:col-span-12" data-gapp-custom-block="edit_recap" x-show="mode === 'edit'" x-cloak>
                    @includeIf('PkgRealisationTache::realisationTache.custom.blocks.edit_recap')
                </div>

            </div>
            <h5 class="border-b pb-1 text-xs font-semibold uppercase tracking-wide" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                {{ __('État') }}
            </h5>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('etat_realisation_tache_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('etat_realisation_tache_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_realisation_tache_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_tache_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_realisation_tache_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgRealisationTache::realisationTache.custom.fields.etat_realisation_tache_id'))
                        @include('PkgRealisationTache::realisationTache.custom.fields.etat_realisation_tache_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_etat_realisation_tache_id"
                        name="etat_realisation_tache_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.etat_realisation_tache_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('etat_realisation_tache_id') || isReadOnly('etat_realisation_tache_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($etatRealisationTaches ?? collect()) as $etatRealisationTache)
                            <option value="{{ $etatRealisationTache->id }}">
                                {{ $etatRealisationTache }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.etat_realisation_tache_id" x-text="errors.etat_realisation_tache_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" data-gapp-custom-block="temps_passe" x-show="mode === 'edit'" x-cloak>
                    @includeIf('PkgRealisationTache::realisationTache.custom.blocks.temps_passe')
                </div>
                <div class="md:col-span-6" x-show="canEditField('note') && ($store.rtModals.hasBareme(channel, mode))">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="note"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_note"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_note" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.note')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgRealisationTache::realisationTache.custom.fields.note'))
                        @include('PkgRealisationTache::realisationTache.custom.fields.note')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_note"
                        name="note"
                        step="0.01"
                        :required="false"
                        :placeholder="__('PkgRealisationTache::realisationTache.note')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.note" x-text="errors.note?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_live_coding') && ($store.rtModals.showLiveCoding(channel, mode))">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_live_coding"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_live_coding"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_live_coding" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.is_live_coding')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgRealisationTache::realisationTache.custom.fields.is_live_coding'))
                        @include('PkgRealisationTache::realisationTache.custom.fields.is_live_coding')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_is_live_coding"
                        name="is_live_coding"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.is_live_coding" x-text="errors.is_live_coding?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('is_rattrapage')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_rattrapage"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_rattrapage"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_rattrapage" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.is_rattrapage')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgRealisationTache::realisationTache.custom.fields.is_rattrapage'))
                        @include('PkgRealisationTache::realisationTache.custom.fields.is_rattrapage')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_is_rattrapage"
                        name="is_rattrapage"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.is_rattrapage" x-text="errors.is_rattrapage?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('remarque_evaluateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarque_evaluateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarque_evaluateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarque_evaluateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.remarque_evaluateur')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgRealisationTache::realisationTache.custom.fields.remarque_evaluateur'))
                        @include('PkgRealisationTache::realisationTache.custom.fields.remarque_evaluateur')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_remarque_evaluateur"
                        name="remarque_evaluateur"
                        :richtext="true"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.remarque_evaluateur" x-text="errors.remarque_evaluateur?.[0]"></p>
                </div>



            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('is_parallel_allowed')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="is_parallel_allowed"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_is_parallel_allowed"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_is_parallel_allowed" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.is_parallel_allowed')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgRealisationTache::realisationTache.custom.fields.is_parallel_allowed'))
                        @include('PkgRealisationTache::realisationTache.custom.fields.is_parallel_allowed')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_is_parallel_allowed"
                        name="is_parallel_allowed"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.is_parallel_allowed" x-text="errors.is_parallel_allowed?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgRealisationTache::realisationTache.custom.slots.form_bottom')
        </form>
        @if(view()->exists('PkgRealisationTache::realisationTache.custom.slots.form_aside'))
            </div>
            <div class="lg:col-span-5" x-show="mode === 'edit' || mode === 'bulk'" x-cloak>
                @include('PkgRealisationTache::realisationTache.custom.slots.form_aside')
            </div>
        </div>
        @endif
        </div>

        @can('index-historiqueRealisationTache')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'historiqueRealisationTaches'" x-cloak>
            @include('PkgRealisationTache::historiqueRealisationTache._index', [
                'isMany' => true,
                'channel' => $channel . '.historiqueRealisationTaches',
                'modalIdPrefix' => $modalIdPrefix . '-historiqueRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'users' => $users ?? collect(),
                'historiqueRealisationTachePermissions' => $historiqueRealisationTachePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-realisationUaProjet')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationUaProjets'" x-cloak>
            @include('PkgApprentissage::realisationUaProjet._index', [
                'isMany' => true,
                'channel' => $channel . '.realisationUaProjets',
                'modalIdPrefix' => $modalIdPrefix . '-realisationUaProjets',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'realisationUas' => $realisationUas ?? collect(),
                'realisationUaProjetPermissions' => $realisationUaProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        @can('index-realisationUaPrototype')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationUaPrototypes'" x-cloak>
            @include('PkgApprentissage::realisationUaPrototype._index', [
                'isMany' => true,
                'channel' => $channel . '.realisationUaPrototypes',
                'modalIdPrefix' => $modalIdPrefix . '-realisationUaPrototypes',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'realisationUas' => $realisationUas ?? collect(),
                'reponseQcms' => $reponseQcms ?? collect(),
                'realisationUaPrototypePermissions' => $realisationUaPrototypePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        </div>

        <div class="aui-modal-footer justify-between" x-show="activeTab === 'main'">
            <div class="flex items-center gap-2">
                <span class="hidden text-xs sm:inline-flex sm:items-center sm:gap-1" style="color: var(--aui-text-muted);">
                    <kbd class="aui-kbd">Ctrl</kbd>+<kbd class="aui-kbd">S</kbd>
                    <span>{{ __('pour enregistrer') }}</span>
                </span>
            </div>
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

        <div class="aui-modal-footer" x-show="mode === 'edit' && activeTab !== 'main'" x-cloak>
            <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationTache-form']);
        }, $__env, $__env))();
    }
@endphp
