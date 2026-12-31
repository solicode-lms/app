{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'consoleEncadrementTuto';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'consoleEncadrementTuto',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgConsolePilotage::consoleEncadrementTuto.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgConsolePilotage::consoleEncadrementTuto.singular'),
        'bulkTitlePrefix' => __('PkgConsolePilotage::consoleEncadrementTuto.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'consoleEncadrementTuto_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'apprenant_nom' => '',
            'etat_code' => '',
            'tache_titre' => '',
            'date_debut_label' => '',
            'priority_score' => '',
        ],
        'urls' => [
            'store' => route('consoleEncadrementTutos.store'),
            'update' => route('consoleEncadrementTutos.update', ['consoleEncadrementTuto' => ':id']),
            'show' => route('consoleEncadrementTutos.show', ['consoleEncadrementTuto' => ':id']),
            'bulkUpdate' => route('consoleEncadrementTutos.bulkUpdate'),
            'dataCalcul' => route('consoleEncadrementTutos.dataCalcul'),
        ],
    ];
@endphp

@section('consoleEncadrementTuto-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgConsolePilotage::consoleEncadrementTuto.singular')"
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

            @includeIf('PkgConsolePilotage::consoleEncadrementTuto.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('apprenant_nom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="apprenant_nom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_apprenant_nom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_apprenant_nom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.apprenant_nom')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.apprenant_nom'))
                        @include('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.apprenant_nom')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_apprenant_nom"
                        name="apprenant_nom"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleEncadrementTuto.apprenant_nom')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.apprenant_nom" x-text="errors.apprenant_nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('etat_code')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_code"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_code"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_code" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.etat_code')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.etat_code'))
                        @include('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.etat_code')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_etat_code"
                        name="etat_code"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleEncadrementTuto.etat_code')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.etat_code" x-text="errors.etat_code?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('tache_titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="tache_titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_tache_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_tache_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.tache_titre')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.tache_titre'))
                        @include('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.tache_titre')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_tache_titre"
                        name="tache_titre"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleEncadrementTuto.tache_titre')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.tache_titre" x-text="errors.tache_titre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_debut_label')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_debut_label"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_debut_label"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_debut_label" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.date_debut_label')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.date_debut_label'))
                        @include('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.date_debut_label')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_date_debut_label"
                        name="date_debut_label"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleEncadrementTuto.date_debut_label')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.date_debut_label" x-text="errors.date_debut_label?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('priority_score')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="priority_score"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_priority_score"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_priority_score" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.priority_score')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.priority_score'))
                        @include('PkgConsolePilotage::consoleEncadrementTuto.custom.fields.priority_score')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_priority_score"
                        name="priority_score"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleEncadrementTuto.priority_score')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.priority_score" x-text="errors.priority_score?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgConsolePilotage::consoleEncadrementTuto.custom.slots.form_bottom')
        </form>
        </div>

        <div class="aui-modal-footer justify-between">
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
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['consoleEncadrementTuto-form']);
        }, $__env, $__env))();
    }
@endphp
