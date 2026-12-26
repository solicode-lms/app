{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'evaluateur';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'evaluateur',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'evaluateur.evaluationRealisationProjets',
                'foreignKey' => 'evaluateur_id',
                'tab' => 'evaluationRealisationProjets',
            ],
        ],
        'width' => 1050,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgEvaluateurs::evaluateur.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgEvaluateurs::evaluateur.singular'),
        'bulkTitlePrefix' => __('PkgEvaluateurs::evaluateur.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'evaluateur_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'nom' => '',
            'prenom' => '',
            'email' => '',
            'organism' => '',
            'telephone' => '',
            'user_id' => '',
            'affectationProjets' => [],
        ],
        'urls' => [
            'store' => route('evaluateurs.store'),
            'update' => route('evaluateurs.update', ['evaluateur' => ':id']),
            'show' => route('evaluateurs.show', ['evaluateur' => ':id']),
            'bulkUpdate' => route('evaluateurs.bulkUpdate'),
            'dataCalcul' => route('evaluateurs.dataCalcul'),
        ],
    ];
@endphp

@section('evaluateur-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgEvaluateurs::evaluateur.singular')"
    size="xl"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        {{-- Onglets fixes disponibles dès que l'entité existe (mode Édition) --}}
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
                <i class="fas fa-user-check"></i>
                <span>{{ __('PkgEvaluateurs::evaluateur.singular') }}</span>
            </button>
            <button type="button"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 px-3.5 py-2 text-xs font-medium transition-colors"
                    :style="activeTab === 'evaluationRealisationProjets'
                        ? { borderColor: 'var(--aui-brand)', color: 'var(--aui-brand)' }
                        : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="activeTab = 'evaluationRealisationProjets'">
                <i class="fas fa-check-square"></i>
                <span>{{ __('PkgEvaluateurs::evaluationRealisationProjet.plural') }}</span>
            </button>
        </div>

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
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.nom')) }}</span>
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
                        placeholder="{{ __('PkgEvaluateurs::evaluateur.nom') }}"
                        x-model="form.nom"
                        @input="markBulkField('nom')"
                    >

                    <p class="aui-error" x-show="errors.nom" x-text="errors.nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('prenom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="prenom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_prenom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_prenom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.prenom')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_prenom"
                        name="prenom"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.prenom }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('prenom')"
                        :disabled="isLocked('prenom')"
                        placeholder="{{ __('PkgEvaluateurs::evaluateur.prenom') }}"
                        x-model="form.prenom"
                        @input="markBulkField('prenom')"
                    >

                    <p class="aui-error" x-show="errors.prenom" x-text="errors.prenom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('email')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="email"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_email"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_email" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.email')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_email"
                        name="email"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.email }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('email')"
                        :disabled="isLocked('email')"
                        placeholder="{{ __('PkgEvaluateurs::evaluateur.email') }}"
                        x-model="form.email"
                        @input="markBulkField('email')"
                    >

                    <p class="aui-error" x-show="errors.email" x-text="errors.email?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('organism')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="organism"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_organism"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_organism" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.organism')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_organism"
                        name="organism"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.organism }"
                        :readonly="isReadOnly('organism')"
                        :disabled="isLocked('organism')"
                        placeholder="{{ __('PkgEvaluateurs::evaluateur.organism') }}"
                        x-model="form.organism"
                        @input="markBulkField('organism')"
                    >

                    <p class="aui-error" x-show="errors.organism" x-text="errors.organism?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('telephone')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="telephone"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_telephone"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_telephone" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.telephone')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_telephone"
                        name="telephone"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.telephone }"
                        :readonly="isReadOnly('telephone')"
                        :disabled="isLocked('telephone')"
                        placeholder="{{ __('PkgEvaluateurs::evaluateur.telephone') }}"
                        x-model="form.telephone"
                        @input="markBulkField('telephone')"
                    >

                    <p class="aui-error" x-show="errors.telephone" x-text="errors.telephone?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('user_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('user_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="user_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_user_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_user_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_user_id"
                        name="user_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.user_id }"
                        :disabled="isLocked('user_id') || isReadOnly('user_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($users ?? collect()) as $user)
                            <option value="{{ $user->id }}">
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('affectationProjets')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="affectationProjets"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_affectationProjets"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_affectationProjets" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationProjets::affectationProjet.plural')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_affectationProjets"
                        name="affectationProjets[]"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.affectationProjets }"
                        :disabled="isLocked('affectationProjets') || isReadOnly('affectationProjets')"
                        multiple="multiple"
                    >
                        @foreach(($affectationProjets ?? collect()) as $affectationProjet)
                            <option value="{{ $affectationProjet->id }}">
                                {{ $affectationProjet }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.affectationProjets" x-text="errors.affectationProjets?.[0]"></p>
                </div>



            </div>
        </form>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'evaluationRealisationProjets'" x-cloak>
            @include('PkgEvaluateurs::evaluationRealisationProjet._index', [
                'isMany' => true,
                'channel' => 'evaluateur.evaluationRealisationProjets',
                'modalIdPrefix' => 'evaluateur-evaluationRealisationProjets',
                'includeModals' => false,
                'lockedFields' => ['evaluateur_id'],
                'realisationProjets' => $realisationProjets ?? collect(),
                'evaluateurs' => $evaluateurs ?? collect(),
                'etatEvaluationProjets' => $etatEvaluationProjets ?? collect(),
                'evaluationRealisationProjetPermissions' => $evaluationRealisationProjetPermissions ?? ($permissions ?? []),
            ])
        </div>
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
            unset($this->sections['evaluateur-form']);
        }, $__env, $__env))();
    }
@endphp
