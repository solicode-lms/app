{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationChapitre';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];

    $formModalConfig = [
        'entity' => 'realisationChapitre',
        'channel' => $channel,
        'afterCreateAction' => 'close',
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationChapitre.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgApprentissage::realisationChapitre.singular'),
        'bulkTitlePrefix' => __('PkgApprentissage::realisationChapitre.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationChapitre_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => [],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'chapitre_id' => '',
            'etat_realisation_chapitre_id' => '',
            'date_debut' => '',
            'date_fin' => '',
            'dernier_update' => '',
            'realisation_ua_id' => '',
            'realisation_tache_id' => '',
            'commentaire_formateur' => '',
        ],
        'urls' => [
            'store' => route('realisationChapitres.store'),
            'update' => route('realisationChapitres.update', ['realisationChapitre' => ':id']),
            'show' => route('realisationChapitres.show', ['realisationChapitre' => ':id']),
            'bulkUpdate' => route('realisationChapitres.bulkUpdate'),
            'dataCalcul' => route('realisationChapitres.dataCalcul'),
        ],
    ];
@endphp

@section('realisationChapitre-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('Core::msg.add') . ' : ' . __('PkgApprentissage::realisationChapitre.singular')"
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
                <div class="md:col-span-12" x-show="canEditField('chapitre_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('chapitre_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="chapitre_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_chapitre_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_chapitre_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.singular')) }}</span>
                            <span style="color: var(--aui-status-danger);" x-show="mode !== 'bulk'">*</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_chapitre_id"
                        name="chapitre_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.chapitre_id }"
                        :required="mode !== 'bulk'"
                        :disabled="isLocked('chapitre_id') || isReadOnly('chapitre_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($chapitres ?? collect()) as $chapitre)
                            <option value="{{ $chapitre->id }}">
                                {{ $chapitre }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.chapitre_id" x-text="errors.chapitre_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('etat_realisation_chapitre_id')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk' && !isLocked('etat_realisation_chapitre_id')"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="etat_realisation_chapitre_id"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_chapitre_id"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_etat_realisation_chapitre_id" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::etatRealisationChapitre.singular')) }}</span>
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_etat_realisation_chapitre_id"
                        name="etat_realisation_chapitre_id"
                        class="aui-select select2 select2Color"
                        :class="{ 'aui-input-error': errors.etat_realisation_chapitre_id }"
                        :disabled="isLocked('etat_realisation_chapitre_id') || isReadOnly('etat_realisation_chapitre_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($etatRealisationChapitres ?? collect()) as $etatRealisationChapitre)
                            <option value="{{ $etatRealisationChapitre->id }}" data-color="{{ $etatRealisationChapitre->sysColor?->hex }}">
                                {{ $etatRealisationChapitre }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.etat_realisation_chapitre_id" x-text="errors.etat_realisation_chapitre_id?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_debut')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_debut"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_debut"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_debut" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationChapitre.date_debut')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_debut"
                        name="date_debut"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_debut }"
                        :readonly="isReadOnly('date_debut')"
                        :disabled="isLocked('date_debut')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_debut"
                        @input="markBulkField('date_debut')"
                    >

                    <p class="aui-error" x-show="errors.date_debut" x-text="errors.date_debut?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('date_fin')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="date_fin"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_date_fin"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_date_fin" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationChapitre.date_fin')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_date_fin"
                        name="date_fin"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.date_fin }"
                        :readonly="isReadOnly('date_fin')"
                        :disabled="isLocked('date_fin')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.date_fin"
                        @input="markBulkField('date_fin')"
                    >

                    <p class="aui-error" x-show="errors.date_fin" x-text="errors.date_fin?.[0]"></p>
                </div>


                <div class="md:col-span-6" x-show="canEditField('dernier_update')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="dernier_update"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_dernier_update"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_dernier_update" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationChapitre.dernier_update')) }}</span>
                        </label>
                    </div>
                    <input
                        id="{{ $modalIdPrefix }}_dernier_update"
                        name="dernier_update"
                        type="text"
                        class="aui-input datetimepicker"
                        :class="{ 'aui-input-error': errors.dernier_update }"
                        :readonly="isReadOnly('dernier_update')"
                        :disabled="isLocked('dernier_update')"
                        placeholder="YYYY-MM-DD HH:mm"
                        x-model="form.dernier_update"
                        @input="markBulkField('dernier_update')"
                    >

                    <p class="aui-error" x-show="errors.dernier_update" x-text="errors.dernier_update?.[0]"></p>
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

                    <p class="aui-error" x-show="errors.realisation_ua_id" x-text="errors.realisation_ua_id?.[0]"></p>
                </div>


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
                        </label>
                    </div>
                    <select
                        id="{{ $modalIdPrefix }}_realisation_tache_id"
                        name="realisation_tache_id"
                        class="aui-select select2"
                        :class="{ 'aui-input-error': errors.realisation_tache_id }"
                        :disabled="isLocked('realisation_tache_id') || isReadOnly('realisation_tache_id')"
                    >
                        <option value="">{{ __('Sélectionnez une option') }}</option>
                        @foreach(($realisationTaches ?? collect()) as $realisationTache)
                            <option value="{{ $realisationTache->id }}">
                                {{ $realisationTache }}
                            </option>
                        @endforeach
                    </select>

                    <p class="aui-error" x-show="errors.realisation_tache_id" x-text="errors.realisation_tache_id?.[0]"></p>
                </div>


                <div class="md:col-span-12" x-show="canEditField('commentaire_formateur')">
                    <div class="mb-1 flex items-center gap-2">
                        <input
                            x-show="mode === 'bulk'"
                            x-cloak
                            type="checkbox"
                            class="aui-checkbox"
                            value="commentaire_formateur"
                            x-model="bulkFields"
                            id="{{ $modalIdPrefix }}_bulk_field_commentaire_formateur"
                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                        >
                        <label for="{{ $modalIdPrefix }}_commentaire_formateur" class="aui-label mb-0">
                            <span>{{ ucfirst(__('PkgApprentissage::realisationChapitre.commentaire_formateur')) }}</span>
                        </label>
                    </div>
                    <textarea
                        id="{{ $modalIdPrefix }}_commentaire_formateur"
                        name="commentaire_formateur"
                        rows="4"
                        class="aui-textarea richText"
                        :class="{ 'aui-input-error': errors.commentaire_formateur }"
                        :readonly="isReadOnly('commentaire_formateur')"
                        :disabled="isLocked('commentaire_formateur')"
                        x-model="form.commentaire_formateur"
                        @input="markBulkField('commentaire_formateur')"
                    ></textarea>

                    <p class="aui-error" x-show="errors.commentaire_formateur" x-text="errors.commentaire_formateur?.[0]"></p>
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
            unset($this->sections['realisationChapitre-form']);
        }, $__env, $__env))();
    }
@endphp
