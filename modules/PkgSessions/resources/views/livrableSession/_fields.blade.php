{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'livrableSession';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'livrableSession',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgSessions::livrableSession.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgSessions::livrableSession.singular'),
        'bulkTitlePrefix' => __('PkgSessions::livrableSession.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'livrableSession_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => false,
        'defaultFields' => [
            'ordre' => '',
            'titre' => '',
            'description' => '',
            'session_formation_id' => '',
            'nature_livrable_id' => '',
        ],
        'urls' => [
            'store' => route('livrableSessions.store'),
            'update' => route('livrableSessions.update', ['livrableSession' => ':id']),
            'show' => route('livrableSessions.show', ['livrableSession' => ':id']),
            'bulkUpdate' => route('livrableSessions.bulkUpdate'),
            'dataCalcul' => route('livrableSessions.dataCalcul'),
        ],
    ];
@endphp

@section('livrableSession-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgSessions::livrableSession.singular')"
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
                            <span>{{ ucfirst(__('PkgSessions::livrableSession.ordre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_ordre"
                        name="ordre"
                        type="number"
                        class="aui-input aui-tabular"
                        :class="{ 'aui-input-error': errors.ordre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('ordre')"
                        :disabled="isLocked('ordre')"
                        placeholder="{{ __('PkgSessions::livrableSession.ordre') }}"
                        x-model="form.ordre"
                        @input="markBulkField('ordre')"
                    >

                    <p class="aui-error" x-show="errors.ordre" x-text="errors.ordre?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('titre')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="titre"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_titre"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_titre" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgSessions::livrableSession.titre')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_titre"
                        name="titre"
                        type="text"
                        class="aui-input"
                        :class="{ 'aui-input-error': errors.titre }"
                        :required="mode !== 'bulk'"
                        :readonly="isReadOnly('titre')"
                        :disabled="isLocked('titre')"
                        placeholder="{{ __('PkgSessions::livrableSession.titre') }}"
                        x-model="form.titre"
                        @input="markBulkField('titre')"
                    >

                    <p class="aui-error" x-show="errors.titre" x-text="errors.titre?.[0]"></p>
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
                            <span>{{ ucfirst(__('PkgSessions::livrableSession.description')) }}</span>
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

                    <p class="aui-error" x-show="errors.session_formation_id" x-text="errors.session_formation_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('nature_livrable_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('nature_livrable_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="nature_livrable_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_nature_livrable_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_nature_livrable_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCreationProjet::natureLivrable.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_nature_livrable_id"
                        name="nature_livrable_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.nature_livrable_id }"
                        :disabled="isLocked('nature_livrable_id') || isReadOnly('nature_livrable_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($natureLivrables ?? collect()) as $natureLivrable)
                            <option value="{{ $natureLivrable->id }}">
                                {{ $natureLivrable }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.nature_livrable_id" x-text="errors.nature_livrable_id?.[0]"></p>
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
            unset($this->sections['livrableSession-form']);
        }, $__env, $__env))();
    }
@endphp
