{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'sessionValidation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'sessionValidation',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::sessionValidation.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::sessionValidation.singular'),
        'bulkTitlePrefix' => __('PkgSessions::sessionValidation.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'sessionValidation_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'session_formation_id' => '',
            'workflow_validation_session_id' => '',
            'user_id' => '',
            'validated_at' => '',
            'remarques' => '',
        ],
        'urls' => [
            'store' => route('sessionValidations.store'),
            'update' => route('sessionValidations.update', ['sessionValidation' => ':id']),
            'show' => route('sessionValidations.show', ['sessionValidation' => ':id']),
            'bulkUpdate' => route('sessionValidations.bulkUpdate'),
            'dataCalcul' => route('sessionValidations.dataCalcul'),
        ],
    ];
@endphp

@section('sessionValidation-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgSessions::sessionValidation.singular')"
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

            @includeIf('PkgSessions::sessionValidation.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('session_formation_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('session_formation_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="session_formation_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_session_formation_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_session_formation_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionValidation.custom.fields.session_formation_id'))
                        @include('PkgSessions::sessionValidation.custom.fields.session_formation_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_session_formation_id"
                        name="session_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.session_formation_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('session_formation_id') || isReadOnly('session_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($sessionFormations ?? collect()) as $sessionFormation)
                            <option value="{{ $sessionFormation->id }}">
                                {{ $sessionFormation }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.session_formation_id" x-text="errors.session_formation_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('workflow_validation_session_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('workflow_validation_session_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="workflow_validation_session_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_workflow_validation_session_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_workflow_validation_session_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionValidation.custom.fields.workflow_validation_session_id'))
                        @include('PkgSessions::sessionValidation.custom.fields.workflow_validation_session_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_workflow_validation_session_id"
                        name="workflow_validation_session_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.workflow_validation_session_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('workflow_validation_session_id') || isReadOnly('workflow_validation_session_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($workflowValidationSessions ?? collect()) as $workflowValidationSession)
                            <option value="{{ $workflowValidationSession->id }}">
                                {{ $workflowValidationSession }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.workflow_validation_session_id" x-text="errors.workflow_validation_session_id?.[0]"></p>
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
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionValidation.custom.fields.user_id'))
                        @include('PkgSessions::sessionValidation.custom.fields.user_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_user_id"
                        name="user_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.user_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('user_id') || isReadOnly('user_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($users ?? collect()) as $user)
                            <option value="{{ $user->id }}">
                                {{ $user }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.user_id" x-text="errors.user_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('validated_at')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="validated_at"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_validated_at"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_validated_at" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionValidation.validated_at')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionValidation.custom.fields.validated_at'))
                        @include('PkgSessions::sessionValidation.custom.fields.validated_at')
                    @else
                    <x-ui.field.datetime
                        id="{{ $modalIdPrefix }}_validated_at"
                        name="validated_at"
                        :required="false"
                        placeholder="YYYY-MM-DD HH:mm"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.validated_at" x-text="errors.validated_at?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('remarques')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarques"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarques"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarques" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::sessionValidation.remarques')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgSessions::sessionValidation.custom.fields.remarques'))
                        @include('PkgSessions::sessionValidation.custom.fields.remarques')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_remarques"
                        name="remarques"
                        :richtext="false"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.remarques" x-text="errors.remarques?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgSessions::sessionValidation.custom.slots.form_bottom')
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
            unset($this->sections['sessionValidation-form']);
        }, $__env, $__env))();
    }
@endphp
