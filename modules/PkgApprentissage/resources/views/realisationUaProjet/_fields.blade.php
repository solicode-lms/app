{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationUaProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'realisationUaProjet',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationUaProjet.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprentissage::realisationUaProjet.singular'),
        'bulkTitlePrefix' => __('PkgApprentissage::realisationUaProjet.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationUaProjet_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'realisation_tache_id' => '',
            'realisation_ua_id' => '',
            'note' => '',
            'remarque_formateur' => '',
        ],
        'urls' => [
            'store' => route('realisationUaProjets.store'),
            'update' => route('realisationUaProjets.update', ['realisationUaProjet' => ':id']),
            'show' => route('realisationUaProjets.show', ['realisationUaProjet' => ':id']),
            'bulkUpdate' => route('realisationUaProjets.bulkUpdate'),
            'dataCalcul' => route('realisationUaProjets.dataCalcul'),
        ],
    ];
@endphp

@section('realisationUaProjet-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationUaProjet.singular')"
    size="lg"
    :flush="true"
>
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
        @if(view()->exists('PkgApprentissage::realisationUaProjet.custom.slots.form_aside'))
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

            @includeIf('PkgApprentissage::realisationUaProjet.custom.slots.form_top')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6" x-show="canEditField('realisation_tache_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('realisation_tache_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisation_tache_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisation_tache_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisation_tache_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgApprentissage::realisationUaProjet.custom.fields.realisation_tache_id'))
                        @include('PkgApprentissage::realisationUaProjet.custom.fields.realisation_tache_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_realisation_tache_id"
                        name="realisation_tache_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_tache_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('realisation_tache_id') || isReadOnly('realisation_tache_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationTaches ?? collect()) as $realisationTache)
                            <option value="{{ $realisationTache->id }}">
                                {{ $realisationTache }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.realisation_tache_id" x-text="errors.realisation_tache_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('realisation_ua_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('realisation_ua_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="realisation_ua_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_realisation_ua_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_realisation_ua_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationUa.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgApprentissage::realisationUaProjet.custom.fields.realisation_ua_id'))
                        @include('PkgApprentissage::realisationUaProjet.custom.fields.realisation_ua_id')
                    @else
                    <select
                        id="{{ $modalIdPrefix }}_realisation_ua_id"
                        name="realisation_ua_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_ua_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('realisation_ua_id') || isReadOnly('realisation_ua_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationUas ?? collect()) as $realisationUa)
                            <option value="{{ $realisationUa->id }}">
                                {{ $realisationUa }}
                            </option>
                        @endforeach
                    </select>

                    @endif
                    <p class="aui-error" x-show="errors.realisation_ua_id" x-text="errors.realisation_ua_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('note')">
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
                            <span>{{ ucfirst(__('PkgApprentissage::realisationUaProjet.note')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgApprentissage::realisationUaProjet.custom.fields.note'))
                        @include('PkgApprentissage::realisationUaProjet.custom.fields.note')
                    @else
                    <x-ui.field.number
                        id="{{ $modalIdPrefix }}_note"
                        name="note"
                        step="0.25"
                        min="0"
                        :required="false"
                        :placeholder="__('PkgApprentissage::realisationUaProjet.note')"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.note" x-text="errors.note?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('remarque_formateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="remarque_formateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_remarque_formateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_remarque_formateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationUaProjet.remarque_formateur')) }}</span>
                        </label>
                    </div>
                    @if(view()->exists('PkgApprentissage::realisationUaProjet.custom.fields.remarque_formateur'))
                        @include('PkgApprentissage::realisationUaProjet.custom.fields.remarque_formateur')
                    @else
                    <x-ui.field.textarea
                        id="{{ $modalIdPrefix }}_remarque_formateur"
                        name="remarque_formateur"
                        :richtext="true"
                        :required="false"
                    />

                    @endif
                    <p class="aui-error" x-show="errors.remarque_formateur" x-text="errors.remarque_formateur?.[0]"></p>
                </div>



            </div>

            @includeIf('PkgApprentissage::realisationUaProjet.custom.slots.form_bottom')
        </form>
        @if(view()->exists('PkgApprentissage::realisationUaProjet.custom.slots.form_aside'))
            </div>
            <div class="lg:col-span-5" x-show="mode === 'edit' || mode === 'bulk'" x-cloak>
                @include('PkgApprentissage::realisationUaProjet.custom.slots.form_aside')
            </div>
        </div>
        @endif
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
            unset($this->sections['realisationUaProjet-form']);
        }, $__env, $__env))();
    }
@endphp
