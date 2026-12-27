{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'equipeProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-tache') ? [
            'channel' => $channel . '.taches',
            'foreignKey' => 'equipe_projet_id',
            'tab' => 'taches',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'equipeProjet',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgCreationProjet::equipeProjet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgCreationProjet::equipeProjet.singular'),
        'bulkTitlePrefix' => __('PkgCreationProjet::equipeProjet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'equipeProjet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'nom' => '',
            'apprenants' => [],
            'description' => '',
            'sys_color_id' => '',
            'projet_id' => '',
        ],
        'urls' => [
            'store' => route('equipeProjets.store'),
            'update' => route('equipeProjets.update', ['equipeProjet' => ':id']),
            'show' => route('equipeProjets.show', ['equipeProjet' => ':id']),
            'bulkUpdate' => route('equipeProjets.bulkUpdate'),
            'dataCalcul' => route('equipeProjets.dataCalcul'),
        ],
    ];
@endphp

@section('equipeProjet-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgCreationProjet::equipeProjet.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
        @if(count($resolvedHasMany) > 0)
        <div x-show="mode === 'edit'"
             x-cloak
             class="flex shrink-0 items-center gap-1 border-b px-5 pt-2"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'main'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'main'">
                <i class="fas fa-users"></i>
                <span>{{ __('PkgCreationProjet::equipeProjet.singular') }}</span>
            </button>
            @can('index-tache')
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'taches'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'taches'">
                <i class="fas fa-tasks"></i>
                <span>{{ __('PkgCreationTache::tache.plural') }}</span>
            </button>
            @endcan
        </div>
        @endif

        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
        <div x-show="activeTab === 'main'">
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
                <div class="md:col-span-6" x-show="canEditField('nom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::equipeProjet.nom')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_nom"
                        name="nom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.nom }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('nom')"
                        :disabled="isLocked('nom')"
                        placeholder="{{ __('PkgCreationProjet::equipeProjet.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('apprenants')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="apprenants"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_apprenants"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_apprenants" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_apprenants"
                        name="apprenants[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.apprenants }"
                        :disabled="isLocked('apprenants') || isReadOnly('apprenants')"
                        multiple="multiple"
                    >
                        @foreach(($apprenants ?? collect()) as $apprenant)
                            <option value="{{ $apprenant->id }}">
                                {{ $apprenant }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.apprenants" x-text="errors.apprenants?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('description')">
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
                            <span>{{ ucfirst(__('PkgCreationProjet::equipeProjet.description')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_description"
                        name="description"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.description }"
                        :readonly="isReadOnly('description')"
                        :disabled="isLocked('description')"
                        x-model="form.description"
                        @input="markBulkField('description')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.description" x-text="errors.description?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('sys_color_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('sys_color_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="sys_color_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_sys_color_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_sys_color_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('Core::sysColor.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_sys_color_id"
                        name="sys_color_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.sys_color_id }"
                        :disabled="isLocked('sys_color_id') || isReadOnly('sys_color_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($sysColors ?? collect()) as $sysColor)
                            <option value="{{ $sysColor->id }}" data-color="{{ $sysColor->hex }}">
                                {{ $sysColor }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.sys_color_id" x-text="errors.sys_color_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('projet_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('projet_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="projet_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_projet_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_projet_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_projet_id"
                        name="projet_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.projet_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('projet_id') || isReadOnly('projet_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($projets ?? collect()) as $projet)
                            <option value="{{ $projet->id }}">
                                {{ $projet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.projet_id" x-text="errors.projet_id?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        @can('index-tache')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'taches'" x-cloak>
            @include('PkgCreationTache::tache._index', [
                'isMany' => true,
                'channel' => $channel . '.taches',
                'modalIdPrefix' => $modalIdPrefix . '-taches',
                'includeModals' => false,
                'lockedFields' => ['equipe_projet_id'],
                'projets' => $projets ?? collect(),
                'equipeProjets' => $equipeProjets ?? collect(),
                'phaseProjets' => $phaseProjets ?? collect(),
                'phaseEvaluations' => $phaseEvaluations ?? collect(),
                'chapitres' => $chapitres ?? collect(),
                'mobilisationUas' => $mobilisationUas ?? collect(),
                'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
                'livrables' => $livrables ?? collect(),
                'tachePermissions' => $tachePermissions ?? ($permissions ?? []),
            ])
        </div>
        @endcan
        </div>

        <div class="aui-modal-footer justify-between" x-show="activeTab === 'main'">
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
            unset($this->sections['equipeProjet-form']);
        }, $__env, $__env))();
    }
@endphp
