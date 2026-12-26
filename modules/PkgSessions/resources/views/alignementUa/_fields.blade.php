{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'alignementUa';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'alignementUa',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::alignementUa.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::alignementUa.singular'),
        'bulkTitlePrefix' => __('PkgSessions::alignementUa.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'alignementUa_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'unite_apprentissage_id' => '',
            'session_formation_id' => '',
            'description' => '',
        ],
        'urls' => [
            'store' => route('alignementUas.store'),
            'update' => route('alignementUas.update', ['alignementUa' => ':id']),
            'show' => route('alignementUas.show', ['alignementUa' => ':id']),
            'bulkUpdate' => route('alignementUas.bulkUpdate'),
            'dataCalcul' => route('alignementUas.dataCalcul'),
        ],
    ];
@endphp

@section('alignementUa-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgSessions::alignementUa.singular')"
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

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('ordre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="ordre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_ordre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_ordre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::alignementUa.ordre')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgSessions::alignementUa.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('unite_apprentissage_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('unite_apprentissage_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="unite_apprentissage_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_unite_apprentissage_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_unite_apprentissage_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_unite_apprentissage_id"
                        name="unite_apprentissage_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.unite_apprentissage_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('unite_apprentissage_id') || isReadOnly('unite_apprentissage_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($uniteApprentissages ?? collect()) as $uniteApprentissage)
                            <option value="{{ $uniteApprentissage->id }}">
                                {{ $uniteApprentissage }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.unite_apprentissage_id" x-text="errors.unite_apprentissage_id?.[0]"></p>
                </div>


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
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_session_formation_id"
                        name="session_formation_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.session_formation_id }"
                        :disabled="isLocked('session_formation_id') || isReadOnly('session_formation_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($sessionFormations ?? collect()) as $sessionFormation)
                            <option value="{{ $sessionFormation->id }}">
                                {{ $sessionFormation }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.session_formation_id" x-text="errors.session_formation_id?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgSessions::alignementUa.description')) }}</span>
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



            </div>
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
            unset($this->sections['alignementUa-form']);
        }, $__env, $__env))();
    }
@endphp
