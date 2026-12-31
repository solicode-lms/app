{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'consoleAbsentsJour';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'consoleAbsentsJour',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgConsolePilotage::consoleAbsentsJour.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgConsolePilotage::consoleAbsentsJour.singular'),
        'bulkTitlePrefix' => __('PkgConsolePilotage::consoleAbsentsJour.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'consoleAbsentsJour_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'code_seance' => '',
            'groupe_nom' => '',
            'est_cloturee' => false,
            'absents_count' => '',
            'non_valides_count' => '',
            'priority_score' => '',
        ],
        'urls' => [
            'store' => route('consoleAbsentsJours.store'),
            'update' => route('consoleAbsentsJours.update', ['consoleAbsentsJour' => ':id']),
            'show' => route('consoleAbsentsJours.show', ['consoleAbsentsJour' => ':id']),
            'bulkUpdate' => route('consoleAbsentsJours.bulkUpdate'),
            'dataCalcul' => route('consoleAbsentsJours.dataCalcul'),
        ],
    ];
@endphp

@section('consoleAbsentsJour-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgConsolePilotage::consoleAbsentsJour.singular')"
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

            @includeIf('PkgConsolePilotage::consoleAbsentsJour.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('code_seance')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="code_seance"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_code_seance"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_code_seance" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.code_seance')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleAbsentsJour.custom.fields.code_seance'))
                        @include('PkgConsolePilotage::consoleAbsentsJour.custom.fields.code_seance')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_code_seance"
                        name="code_seance"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleAbsentsJour.code_seance')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.code_seance" x-text="errors.code_seance?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('groupe_nom')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="groupe_nom"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_groupe_nom"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_groupe_nom" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.groupe_nom')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleAbsentsJour.custom.fields.groupe_nom'))
                        @include('PkgConsolePilotage::consoleAbsentsJour.custom.fields.groupe_nom')
                    @else
                    <x-ui.field.text
                        id="{{ $modalIdPrefix }}_groupe_nom"
                        name="groupe_nom"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleAbsentsJour.groupe_nom')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.groupe_nom" x-text="errors.groupe_nom?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('est_cloturee')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="est_cloturee"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_est_cloturee"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_est_cloturee" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.est_cloturee')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleAbsentsJour.custom.fields.est_cloturee'))
                        @include('PkgConsolePilotage::consoleAbsentsJour.custom.fields.est_cloturee')
                    @else
                    <x-ui.field.boolean
                        id="{{ $modalIdPrefix }}_est_cloturee"
                        name="est_cloturee"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.est_cloturee" x-text="errors.est_cloturee?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('absents_count')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="absents_count"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_absents_count"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_absents_count" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.absents_count')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleAbsentsJour.custom.fields.absents_count'))
                        @include('PkgConsolePilotage::consoleAbsentsJour.custom.fields.absents_count')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_absents_count"
                        name="absents_count"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleAbsentsJour.absents_count')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.absents_count" x-text="errors.absents_count?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('non_valides_count')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="non_valides_count"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_non_valides_count"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_non_valides_count" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.non_valides_count')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleAbsentsJour.custom.fields.non_valides_count'))
                        @include('PkgConsolePilotage::consoleAbsentsJour.custom.fields.non_valides_count')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_non_valides_count"
                        name="non_valides_count"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleAbsentsJour.non_valides_count')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.non_valides_count" x-text="errors.non_valides_count?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.priority_score')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgConsolePilotage::consoleAbsentsJour.custom.fields.priority_score'))
                        @include('PkgConsolePilotage::consoleAbsentsJour.custom.fields.priority_score')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_priority_score"
                        name="priority_score"
                        :required="false"
                        :placeholder="__('PkgConsolePilotage::consoleAbsentsJour.priority_score')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.priority_score" x-text="errors.priority_score?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgConsolePilotage::consoleAbsentsJour.custom.slots.form_bottom')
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
            unset($this->sections['consoleAbsentsJour-form']);
        }, $__env, $__env))();
    }
@endphp
