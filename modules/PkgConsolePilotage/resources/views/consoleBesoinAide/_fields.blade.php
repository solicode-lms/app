{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'consoleBesoinAide';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'consoleBesoinAide',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgConsolePilotage::consoleBesoinAide.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgConsolePilotage::consoleBesoinAide.singular'),
        'bulkTitlePrefix' => __('PkgConsolePilotage::consoleBesoinAide.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'consoleBesoinAide_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'apprenant_nom' => '',
            'tache_titre' => '',
            'source' => '',
            'etat_code' => '',
            'priority_score' => '',
        ],
        'urls' => [
            'store' => route('consoleBesoinAides.store'),
            'update' => route('consoleBesoinAides.update', ['consoleBesoinAide' => ':id']),
            'show' => route('consoleBesoinAides.show', ['consoleBesoinAide' => ':id']),
            'bulkUpdate' => route('consoleBesoinAides.bulkUpdate'),
            'dataCalcul' => route('consoleBesoinAides.dataCalcul'),
        ],
    ];
@endphp

@section('consoleBesoinAide-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgConsolePilotage::consoleBesoinAide.singular')"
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

            @includeIf('PkgConsolePilotage::consoleBesoinAide.custom.slots.form_top')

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
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleBesoinAide.apprenant_nom')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleBesoinAide.custom.fields.apprenant_nom'))
                        @include('PkgConsolePilotage::consoleBesoinAide.custom.fields.apprenant_nom')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_apprenant_nom"
                        name="apprenant_nom"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleBesoinAide.apprenant_nom')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.apprenant_nom" x-text="errors.apprenant_nom?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleBesoinAide.tache_titre')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleBesoinAide.custom.fields.tache_titre'))
                        @include('PkgConsolePilotage::consoleBesoinAide.custom.fields.tache_titre')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_tache_titre"
                        name="tache_titre"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleBesoinAide.tache_titre')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.tache_titre" x-text="errors.tache_titre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('source')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="source"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_source"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_source" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleBesoinAide.source')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleBesoinAide.custom.fields.source'))
                        @include('PkgConsolePilotage::consoleBesoinAide.custom.fields.source')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_source"
                        name="source"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleBesoinAide.source')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.source" x-text="errors.source?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleBesoinAide.etat_code')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleBesoinAide.custom.fields.etat_code'))
                        @include('PkgConsolePilotage::consoleBesoinAide.custom.fields.etat_code')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_etat_code"
                        name="etat_code"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleBesoinAide.etat_code')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.etat_code" x-text="errors.etat_code?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleBesoinAide.priority_score')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleBesoinAide.custom.fields.priority_score'))
                        @include('PkgConsolePilotage::consoleBesoinAide.custom.fields.priority_score')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_priority_score"
                        name="priority_score"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleBesoinAide.priority_score')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.priority_score" x-text="errors.priority_score?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgConsolePilotage::consoleBesoinAide.custom.slots.form_bottom')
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
            unset($this->sections['consoleBesoinAide-form']);
        }, $__env, $__env))();
    }
@endphp
