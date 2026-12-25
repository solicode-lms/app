@extends('PkgRealisationTache::realisationTache._fields')

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $tachesMetaPayload = $tachesMeta ?? [];
    $etatsByFormateurPayload = $etatsByFormateur
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateur();
    $resolvedIsEvaluateur = $isEvaluateur
        ?? (bool) (auth()->user() && auth()->user()->hasRole(\Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE));

    $formModalConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'afterCreateAction' => 'edit',
        'editHasMany' => true,
        'hasMany' => [
            [
                'channel' => 'realisationTache.historiqueRealisationTaches',
                'foreignKey' => 'realisation_tache_id',
                'tab' => 'historiqueRealisationTaches',
            ],
        ],
        'width' => 1200,
        'createTitle' => __('Core::msg.add') . ' : ' . __('PkgRealisationTache::realisationTache.singular'),
        'editTitlePrefix' => __('Core::msg.edit') . ' : ' . __('PkgRealisationTache::realisationTache.singular'),
        'bulkTitlePrefix' => __('PkgRealisationTache::realisationTache.singular') . ' : ' . __('Core::msg.edition_en_masse'),
        'bulkIdsKey' => 'realisationTache_ids',
        'lockedFields' => $lockedFields,
        'immutableFields' => [],
        'readOnlyFields' => ['tache_id'],
        'computedFields' => [],
        'editableFields' => $editableFields ?? [],
        'editOnFullScreen' => true,
        'defaultFields' => [
            'tache_id' => '',
            'etat_realisation_tache_id' => '',
            'remarque_evaluateur' => '',
            'note' => '',
            'is_live_coding' => false,
            'remarques_formateur' => '',
            'remarques_apprenant' => '',
        ],
        'urls' => [
            'store' => route('realisationTaches.store'),
            'update' => route('realisationTaches.update', ['realisationTache' => ':id']),
            'show' => route('realisationTaches.show', ['realisationTache' => ':id']),
            'bulkUpdate' => route('realisationTaches.bulkUpdate'),
            'dataCalcul' => route('realisationTaches.dataCalcul'),
        ],
    ];

    $chatUrls = [
        'index' => route('realisationTaches.messages.index', ['realisationTache' => ':id']),
        'store' => route('realisationTaches.messages.store', ['realisationTache' => ':id']),
        'update' => route('realisationTaches.messages.update', ['realisationTache' => ':id', 'message' => ':msgId']),
        'destroy' => route('realisationTaches.messages.destroy', ['realisationTache' => ':id', 'message' => ':msgId']),
    ];
@endphp

@section('realisationTache-form')
<div id="{{ $modalIdPrefix }}-form-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-form" data-width="1200">
    <div x-data='entityFormModal(@json($formModalConfig))' x-cloak>
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <ul class="nav nav-tabs mb-3" x-show="mode === 'edit'" x-cloak>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'main' }"
                   @click.prevent="activeTab = 'main'">
                    <i class="fas fa-laptop-code mr-1"></i> {{ __('PkgRealisationTache::realisationTache.singular') }}
                </a>
            </li>
            <li class="nav-item">
                <a href="#"
                   class="nav-link"
                   :class="{ 'active': activeTab === 'historiqueRealisationTaches' }"
                   @click.prevent="activeTab = 'historiqueRealisationTaches'">
                    <i class="fas fa-history mr-1"></i> {{ __('PkgRealisationTache::historiqueRealisationTache.plural') }}
                </a>
            </li>
        </ul>

        <div x-show="activeTab === 'main'">
            <div class="row"
                 x-data="realisationTacheModalEnhancer({
                     prefix: '{{ $modalIdPrefix }}',
                     tachesMeta: @js($tachesMetaPayload),
                     etatsByFormateur: @js($etatsByFormateurPayload),
                     showUrl: @js($formModalConfig['urls']['show'])
                 })"
                 x-effect="syncState(isOpen, mode, entityId, form.tache_id, form.etat_realisation_tache_id)">
                {{-- Colonne gauche : Formulaire (plein écran en création/masse, 7/12 en édition) --}}
                <div :class="mode === 'edit' ? 'col-12 col-lg-7' : 'col-12'">
                    <form id="{{ $modalIdPrefix }}-form"
                          class="crud-form custom-form"
                          @submit.prevent="submit()"
                          novalidate>
                        <div class="px-1 pt-1 pb-2">
                            <div class="alert alert-danger" x-show="generalError" x-cloak x-text="generalError"></div>

                            <div class="alert alert-light border py-2 px-3 small mb-3" x-show="mode === 'bulk'" x-cloak>
                                <i class="fas fa-info-circle text-info mr-1"></i>
                                {{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}
                            </div>

                            <h6 class="debut-groupe-title text-info">{{ __('Informations générales') }}</h6>
                            <hr class="debut-groupe-hr">
                            <div class="row">
                                <div class="form-group col-12 col-md-12" x-show="canEditField('tache_id')">
                                    <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('tache_id')" x-cloak>
                                        <input
                                            type="checkbox"
                                            class="check-input"
                                            value="tache_id"
                                            x-model="bulkFields"
                                            id="{{ $modalIdPrefix }}_bulk_field_tache_id"
                                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                        >
                                    </div>
                                    <label for="{{ $modalIdPrefix }}_tache_id">
                                        {{ ucfirst(__('PkgCreationTache::tache.singular')) }}
                                        <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                                    </label>
                                    <select
                                        id="{{ $modalIdPrefix }}_tache_id"
                                        name="tache_id"
                                        class="form-control select2"
                                        :class="{ 'is-invalid': errors.tache_id, 'bg-light': isReadOnly('tache_id') }"
                                        :required="mode !== 'bulk'"
                                        :disabled="isLocked('tache_id') || isReadOnly('tache_id')"
                                    >
                                        <option value="">{{ __('Sélectionnez une option') }}</option>
                                        @foreach(($taches ?? collect()) as $tache)
                                            <option value="{{ $tache->id }}">
                                                {{ $tache }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback d-block" x-show="errors.tache_id" x-text="errors.tache_id?.[0]"></div>
                                </div>
                            </div>

                            <h6 class="debut-groupe-title text-info">{{ __('État') }}</h6>
                            <hr class="debut-groupe-hr">
                            <div class="row">
                                <div class="form-group col-12 col-md-6" x-show="canEditField('etat_realisation_tache_id')">
                                    <div class="bulk-check" x-show="mode === 'bulk' && !isLocked('etat_realisation_tache_id')" x-cloak>
                                        <input
                                            type="checkbox"
                                            class="check-input"
                                            value="etat_realisation_tache_id"
                                            x-model="bulkFields"
                                            id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_tache_id"
                                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                        >
                                    </div>
                                    <label for="{{ $modalIdPrefix }}_etat_realisation_tache_id">
                                        {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}
                                        <span class="text-danger" x-show="mode !== 'bulk'">*</span>
                                    </label>
                                    <select
                                        id="{{ $modalIdPrefix }}_etat_realisation_tache_id"
                                        name="etat_realisation_tache_id"
                                        class="form-control select2 select2Color"
                                        :class="{ 'is-invalid': errors.etat_realisation_tache_id, 'bg-light': isReadOnly('etat_realisation_tache_id') }"
                                        :required="mode !== 'bulk'"
                                        :disabled="isLocked('etat_realisation_tache_id') || isReadOnly('etat_realisation_tache_id')"
                                    >
                                        <option value="">{{ __('Sélectionnez une option') }}</option>
                                        @foreach(($etatRealisationTaches ?? collect()) as $etatRealisationTache)
                                            <option value="{{ $etatRealisationTache->id }}" data-color="{{ $etatRealisationTache->sysColor?->hex }}">
                                                {{ $etatRealisationTache }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback d-block" x-show="errors.etat_realisation_tache_id" x-text="errors.etat_realisation_tache_id?.[0]"></div>
                                </div>

                                <div class="form-group col-12 col-md-6" x-show="canEditField('note') && hasBareme(mode)">
                                    <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                                        <input
                                            type="checkbox"
                                            class="check-input"
                                            value="note"
                                            x-model="bulkFields"
                                            id="{{ $modalIdPrefix }}_bulk_field_note"
                                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                        >
                                    </div>
                                    <label for="{{ $modalIdPrefix }}_note">
                                        {{ ucfirst(__('PkgRealisationTache::realisationTache.note')) }}
                                    </label>
                                    <input
                                        id="{{ $modalIdPrefix }}_note"
                                        name="note"
                                        type="number"
                                        step="0.25"
                                        min="0"
                                        :max="currentBareme() !== null ? currentBareme() : null"
                                        class="form-control"
                                        :class="{ 'is-invalid': errors.note, 'bg-light': isReadOnly('note') }"
                                        :readonly="isReadOnly('note')"
                                        :disabled="isLocked('note')"
                                        placeholder="{{ __('PkgRealisationTache::realisationTache.note') }}"
                                        x-model="form.note"
                                        @input="markBulkField('note')"
                                    >
                                    <small class="form-text text-muted gapp-note-bareme-hint" x-show="noteHintText()" x-text="noteHintText()"></small>
                                    <div class="invalid-feedback d-block" x-show="errors.note" x-text="errors.note?.[0]"></div>
                                </div>

                                <div class="form-group col-12 col-md-6" x-show="canEditField('is_live_coding') && showLiveCodingField(mode)">
                                    <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                                        <input
                                            type="checkbox"
                                            class="check-input"
                                            value="is_live_coding"
                                            x-model="bulkFields"
                                            id="{{ $modalIdPrefix }}_bulk_field_is_live_coding"
                                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                        >
                                    </div>
                                    <label for="{{ $modalIdPrefix }}_is_live_coding">
                                        {{ ucfirst(__('PkgRealisationTache::realisationTache.is_live_coding')) }}
                                    </label>
                                    <div class="custom-control custom-switch mt-2">
                                        <input
                                            type="checkbox"
                                            class="custom-control-input"
                                            :class="{ 'bg-light': isReadOnly('is_live_coding') }"
                                            id="{{ $modalIdPrefix }}_is_live_coding"
                                            name="is_live_coding"
                                            :disabled="isLocked('is_live_coding') || isReadOnly('is_live_coding')"
                                            x-model="form.is_live_coding"
                                            @change="markBulkField('is_live_coding')"
                                        >
                                        <label class="custom-control-label" for="{{ $modalIdPrefix }}_is_live_coding" x-text="form.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></label>
                                    </div>
                                    <div class="invalid-feedback d-block" x-show="errors.is_live_coding" x-text="errors.is_live_coding?.[0]"></div>
                                </div>
                            </div>

                            <h6 class="debut-groupe-title text-info">{{ __('Remarques') }}</h6>
                            <hr class="debut-groupe-hr">
                            <div class="row">
                                <div class="form-group col-12 col-md-6" x-show="canEditField('remarques_formateur')">
                                    <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                                        <input
                                            type="checkbox"
                                            class="check-input"
                                            value="remarques_formateur"
                                            x-model="bulkFields"
                                            id="{{ $modalIdPrefix }}_bulk_field_remarques_formateur"
                                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                        >
                                    </div>
                                    <label for="{{ $modalIdPrefix }}_remarques_formateur">
                                        {{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_formateur')) }}
                                    </label>
                                    <textarea
                                        id="{{ $modalIdPrefix }}_remarques_formateur"
                                        name="remarques_formateur"
                                        rows="4"
                                        class="form-control richText"
                                        :class="{ 'is-invalid': errors.remarques_formateur, 'bg-light': isReadOnly('remarques_formateur') }"
                                        :readonly="isReadOnly('remarques_formateur')"
                                        :disabled="isLocked('remarques_formateur')"
                                        x-model="form.remarques_formateur"
                                        @input="markBulkField('remarques_formateur')"
                                    ></textarea>
                                    <small class="form-text text-info gapp-revision-hint mt-1">
                                        <i class="fas fa-info-circle mr-1"></i>{{ __('Ajouter ou modifier une remarque formateur bascule la tâche en « Révision nécessaire » (hors états finaux ou changement d’état manuel).') }}
                                    </small>
                                    <div class="invalid-feedback d-block" x-show="errors.remarques_formateur" x-text="errors.remarques_formateur?.[0]"></div>
                                </div>

                                <div class="form-group col-12 col-md-6" x-show="canEditField('remarques_apprenant')">
                                    <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                                        <input
                                            type="checkbox"
                                            class="check-input"
                                            value="remarques_apprenant"
                                            x-model="bulkFields"
                                            id="{{ $modalIdPrefix }}_bulk_field_remarques_apprenant"
                                            title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                        >
                                    </div>
                                    <label for="{{ $modalIdPrefix }}_remarques_apprenant">
                                        {{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_apprenant')) }}
                                    </label>
                                    <textarea
                                        id="{{ $modalIdPrefix }}_remarques_apprenant"
                                        name="remarques_apprenant"
                                        rows="4"
                                        class="form-control richText"
                                        :class="{ 'is-invalid': errors.remarques_apprenant, 'bg-light': isReadOnly('remarques_apprenant') }"
                                        :readonly="isReadOnly('remarques_apprenant')"
                                        :disabled="isLocked('remarques_apprenant')"
                                        x-model="form.remarques_apprenant"
                                        @input="markBulkField('remarques_apprenant')"
                                    ></textarea>
                                    <div class="invalid-feedback d-block" x-show="errors.remarques_apprenant" x-text="errors.remarques_apprenant?.[0]"></div>
                                </div>
                            </div>

                            @if($resolvedIsEvaluateur)
                                <div class="row">
                                    <div class="form-group col-12 col-md-12" x-show="canEditField('remarque_evaluateur')">
                                        <div class="bulk-check" x-show="mode === 'bulk'" x-cloak>
                                            <input
                                                type="checkbox"
                                                class="check-input"
                                                value="remarque_evaluateur"
                                                x-model="bulkFields"
                                                id="{{ $modalIdPrefix }}_bulk_field_remarque_evaluateur"
                                                title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}"
                                            >
                                        </div>
                                        <label for="{{ $modalIdPrefix }}_remarque_evaluateur">
                                            {{ ucfirst(__('PkgRealisationTache::realisationTache.remarque_evaluateur')) }}
                                        </label>
                                        <textarea
                                            id="{{ $modalIdPrefix }}_remarque_evaluateur"
                                            name="remarque_evaluateur"
                                            rows="4"
                                            class="form-control richText"
                                            :class="{ 'is-invalid': errors.remarque_evaluateur, 'bg-light': isReadOnly('remarque_evaluateur') }"
                                            :readonly="isReadOnly('remarque_evaluateur')"
                                            :disabled="isLocked('remarque_evaluateur')"
                                            x-model="form.remarque_evaluateur"
                                            @input="markBulkField('remarque_evaluateur')"
                                        ></textarea>
                                        <div class="invalid-feedback d-block" x-show="errors.remarque_evaluateur" x-text="errors.remarque_evaluateur?.[0]"></div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end align-items-center">
                            <button type="button" class="btn btn-default" @click="close()">
                                <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                            </button>
                            <button type="submit" class="btn btn-info ml-2" :disabled="submitting">
                                <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                                <i class="fas fa-save mr-1" x-show="!submitting"></i>
                                <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Colonne droite : Chat WhatsApp (mode Édition uniquement, hors <form>) --}}
                <div class="col-12 col-lg-5 mt-3 mt-lg-0" x-show="mode === 'edit'" x-cloak>
                    <div class="card card-outline card-success mb-0 d-flex flex-column h-100"
                         style="min-height: 460px; max-height: 70vh;"
                         x-data="realisationTacheChat(@js($chatUrls))"
                         x-effect="syncTarget(isOpen && mode === 'edit' ? entityId : null)">
                        <div class="card-header py-2 px-3 bg-white d-flex align-items-center justify-content-between">
                            <span class="font-weight-bold small text-dark">
                                <i class="fab fa-whatsapp text-success mr-1"></i>
                                {{ __('Échanges sur la tâche') }}
                            </span>
                            <span class="badge badge-pill badge-light border" x-text="messages.length"></span>
                        </div>

                        <div class="card-body p-3 overflow-auto flex-grow-1"
                             x-ref="messagesContainer"
                             style="background-color: #efeae2; min-height: 300px; max-height: 460px;">
                            <template x-if="loading">
                                <div class="text-center text-muted small py-4">
                                    <i class="fas fa-spinner fa-spin mr-1"></i>{{ __('Chargement des messages...') }}
                                </div>
                            </template>

                            <template x-if="!loading && errorMessage">
                                <div class="alert alert-warning py-2 px-3 small mb-0" x-text="errorMessage"></div>
                            </template>

                            <template x-if="!loading && !errorMessage && messages.length === 0">
                                <div class="text-center text-muted small py-5">
                                    <i class="far fa-comments fa-lg d-block mb-2"></i>
                                    <span>{{ __('Aucun message pour le moment.') }}</span>
                                </div>
                            </template>

                            <template x-for="(msg, index) in messages" :key="msg.id">
                                <div>
                                    {{-- Séparateur de date --}}
                                    <template x-if="index === 0 || messages[index - 1].date_label !== msg.date_label">
                                        <div class="text-center my-2">
                                            <span class="badge badge-light border px-2 py-1 text-muted shadow-sm"
                                                  style="font-size: 0.72rem;"
                                                  x-text="msg.date_label"></span>
                                        </div>
                                    </template>

                                    {{-- Bulle message --}}
                                    <div class="d-flex mb-2" :class="msg.is_mine ? 'justify-content-end' : 'justify-content-start'">
                                        <div class="rounded px-3 py-2 shadow-sm position-relative"
                                             style="max-width: 85%; font-size: 0.86rem;"
                                             :style="msg.is_mine ? 'background-color: #d9fdd3;' : 'background-color: #ffffff;'">
                                            <div class="d-flex align-items-center justify-content-between mb-1" style="gap: 8px;">
                                                <small class="font-weight-bold"
                                                       :class="msg.sender_role === 'formateur' ? 'text-info' : 'text-success'"
                                                       x-text="msg.sender_name"></small>
                                                <div class="d-inline-flex align-items-center" style="gap: 4px;" x-show="msg.can_edit || msg.can_delete">
                                                    <template x-if="msg.can_edit">
                                                        <button type="button"
                                                                class="btn btn-xs btn-link text-muted p-0"
                                                                @click="startEdit(msg)"
                                                                title="{{ __('Modifier') }}">
                                                            <i class="fas fa-pen fa-xs"></i>
                                                        </button>
                                                    </template>
                                                    <template x-if="msg.can_delete">
                                                        <button type="button"
                                                                class="btn btn-xs btn-link text-danger p-0 ml-1"
                                                                @click="deleteMessage(msg)"
                                                                title="{{ __('Supprimer') }}">
                                                            <i class="fas fa-trash fa-xs"></i>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>

                                            <div class="text-dark" style="white-space: pre-wrap; word-break: break-word;" x-text="msg.commentaire"></div>

                                            <div class="text-right text-muted mt-1" style="font-size: 0.7rem;">
                                                <span x-text="msg.time_label"></span>
                                                <template x-if="msg.is_edited">
                                                    <span class="ml-1 font-italic">{{ __('(modifié)') }}</span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="card-footer p-2 bg-light border-top">
                            <template x-if="editingId !== null">
                                <div class="d-flex align-items-center justify-content-between bg-white border rounded px-2 py-1 mb-2 small">
                                    <span class="text-info font-weight-bold">
                                        <i class="fas fa-pen mr-1"></i>{{ __('Modification du message') }}
                                    </span>
                                    <button type="button" class="btn btn-xs btn-link text-secondary p-0" @click="cancelEdit()">
                                        {{ __('Annuler') }} (Échap)
                                    </button>
                                </div>
                            </template>

                            <div class="input-group input-group-sm">
                                <textarea
                                    x-ref="chatInput"
                                    x-model="draft"
                                    rows="2"
                                    class="form-control"
                                    placeholder="{{ __('Écrire un message... (Entrée pour envoyer)') }}"
                                    :disabled="sending"
                                    @keydown.enter.exact.prevent="sendMessage()"
                                    @keydown.escape="if (editingId !== null) { $event.preventDefault(); $event.stopPropagation(); cancelEdit(); }"
                                    style="resize: none;"
                                ></textarea>
                                <div class="input-group-append">
                                    <button type="button"
                                            class="btn btn-success"
                                            :disabled="sending || !draft.trim()"
                                            @click="sendMessage()"
                                            :title="editingId !== null ? '{{ __('Enregistrer') }}' : '{{ __('Envoyer') }}'">
                                        <i class="fas fa-spinner fa-spin" x-show="sending" x-cloak></i>
                                        <i :class="editingId !== null ? 'fas fa-check' : 'fas fa-paper-plane'" x-show="!sending"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'historiqueRealisationTaches'" x-cloak>
            @include('PkgRealisationTache::historiqueRealisationTache._index', [
                'isMany' => true,
                'channel' => 'realisationTache.historiqueRealisationTaches',
                'modalIdPrefix' => 'realisationTache-historiqueRealisationTaches',
                'includeModals' => false,
                'lockedFields' => ['realisation_tache_id'],
                'realisationTaches' => $realisationTaches ?? collect(),
                'users' => $users ?? collect(),
                'historiqueRealisationTachePermissions' => $historiqueRealisationTachePermissions ?? ($permissions ?? []),
            ])

            <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </div>
</div>

@once
<script>
window.realisationTacheModalEnhancer = function (cfg) {
    return {
        prefix: cfg?.prefix || 'realisationTache',
        tachesMeta: cfg?.tachesMeta || {},
        etatsByFormateur: cfg?.etatsByFormateur || {},
        showUrl: cfg?.showUrl || '',
        itemsCache: {},
        _fetchingIds: {},
        _currentMode: 'create',
        _currentEntityId: null,
        _currentTacheId: '',
        _lastFilterSig: '',

        init() {
            const onOpen = (event) => {
                const detail = event.detail || {};
                if (detail.entity && detail.entity !== 'realisationTache') return;
                if (detail.item && detail.item.id) {
                    this.itemsCache[String(detail.item.id)] = detail.item;
                }
            };
            window.addEventListener('gapp:open-edit', onOpen);
            window.addEventListener('gapp:open-create', () => {
                this._lastFilterSig = '';
            });
            window.addEventListener('gapp:open-bulk-edit', () => {
                this._lastFilterSig = '';
            });
        },

        syncState(isOpen, mode, entityId, formTacheId, formEtatId) {
            this._currentMode = mode || 'create';
            this._currentEntityId = entityId || null;
            this._currentTacheId = String(formTacheId || '');

            if (!isOpen) {
                this._lastFilterSig = '';
                return;
            }

            const etatSelect = document.getElementById(this.prefix + '_etat_realisation_tache_id');
            if (!etatSelect || !window.GappUI?.Select2Adapter) {
                return;
            }

            if (mode !== 'edit') {
                const restoreSig = `${mode}::all`;
                if (this._lastFilterSig !== restoreSig) {
                    this._lastFilterSig = restoreSig;
                    setTimeout(() => {
                        window.GappUI.Select2Adapter.restoreInitialOptions(etatSelect, String(formEtatId || ''));
                    }, 30);
                }
                return;
            }

            const cached = entityId ? this.itemsCache[String(entityId)] : null;
            const tacheId = String(formTacheId || cached?.tache_id || '');
            const meta = this.tachesMeta[tacheId] || {};
            let formateurId = cached?.formateur_id ?? meta?.formateur_id ?? null;

            if (!formateurId && entityId && this.showUrl && !this._fetchingIds[String(entityId)]) {
                this._fetchingIds[String(entityId)] = true;
                window.GappUI.HttpClient.get(this.showUrl.replace(':id', String(entityId)))
                    .then((payload) => {
                        const loaded = payload?.item || payload;
                        if (loaded && loaded.id) {
                            this.itemsCache[String(loaded.id)] = loaded;
                            this._lastFilterSig = '';
                            this.applyFormateurEtats(etatSelect, loaded.formateur_id, String(loaded.etat_realisation_tache_id || formEtatId || ''));
                        }
                    })
                    .catch(() => {})
                    .finally(() => {
                        delete this._fetchingIds[String(entityId)];
                    });
                return;
            }

            this.applyFormateurEtats(etatSelect, formateurId, String(formEtatId || ''));
        },

        applyFormateurEtats(etatSelect, formateurId, selectedEtatId) {
            if (!etatSelect || !window.GappUI?.Select2Adapter) return;
            const fKey = formateurId ? String(formateurId) : '';
            const options = fKey && Array.isArray(this.etatsByFormateur[fKey])
                ? this.etatsByFormateur[fKey]
                : null;

            if (!options) return;

            const sig = `edit::${this._currentEntityId || ''}::${fKey}::${selectedEtatId}`;
            if (this._lastFilterSig === sig) return;
            this._lastFilterSig = sig;

            setTimeout(() => {
                window.GappUI.Select2Adapter.updateOptions(etatSelect, options, selectedEtatId);
            }, 30);
        },

        currentCachedItem() {
            return this._currentEntityId ? (this.itemsCache[String(this._currentEntityId)] || null) : null;
        },

        currentMeta() {
            const cached = this.currentCachedItem();
            const tacheId = String(this._currentTacheId || cached?.tache_id || '');
            return this.tachesMeta[tacheId] || {};
        },

        currentBareme() {
            const cached = this.currentCachedItem();
            const meta = this.currentMeta();
            const raw = cached?.tache_bareme ?? meta?.note ?? null;
            if (raw === null || raw === undefined || raw === '') return null;
            const num = Number(raw);
            return Number.isFinite(num) ? num : null;
        },

        hasBareme(mode) {
            if (mode === 'bulk') return true;
            const bareme = this.currentBareme();
            return bareme !== null && bareme > 0;
        },

        noteHintText() {
            const bareme = this.currentBareme();
            const cached = this.currentCachedItem();
            const baremeText = (bareme !== null && bareme > 0)
                ? 'Barème : 0 à ' + bareme.toFixed(2)
                : '';
            const avgText = (cached?.average_note !== null && cached?.average_note !== undefined)
                ? 'Moyenne : ' + Number(cached.average_note).toFixed(2)
                : '';
            return [baremeText, avgText].filter(Boolean).join(' · ');
        },

        showLiveCodingField(mode) {
            if (mode === 'bulk') return true;
            const cached = this.currentCachedItem();
            const meta = this.currentMeta();
            const flag = cached?.is_live_coding_task ?? meta?.is_live_coding_task;
            if (flag === undefined || flag === null) return true;
            return Boolean(flag);
        }
    };
};

window.realisationTacheChat = function (urls) {
    return {
        urls: urls || {},
        activeTaskId: null,
        messages: [],
        draft: '',
        editingId: null,
        loading: false,
        sending: false,
        errorMessage: '',

        syncTarget(taskId) {
            const nextId = taskId ? Number(taskId) : null;
            if (nextId === this.activeTaskId) return;

            this.activeTaskId = nextId;
            this.messages = [];
            this.draft = '';
            this.editingId = null;
            this.errorMessage = '';

            if (nextId) {
                this.fetchMessages(nextId);
            }
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.messagesContainer;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },

        async fetchMessages(taskId) {
            if (!taskId || !this.urls.index) return;
            this.loading = true;
            this.errorMessage = '';
            try {
                const res = await window.GappUI.HttpClient.get(this.urls.index.replace(':id', String(taskId)));
                if (this.activeTaskId !== taskId) return;
                this.messages = Array.isArray(res?.data) ? res.data : [];
                this.scrollToBottom();
            } catch (error) {
                if (this.activeTaskId !== taskId) return;
                this.errorMessage = error?.message || 'Impossible de charger les messages.';
            } finally {
                if (this.activeTaskId === taskId) {
                    this.loading = false;
                }
            }
        },

        startEdit(msg) {
            if (!msg?.can_edit) return;
            this.editingId = msg.id;
            this.draft = msg.commentaire || '';
            this.$nextTick(() => {
                this.$refs.chatInput?.focus();
            });
        },

        cancelEdit() {
            this.editingId = null;
            this.draft = '';
        },

        async sendMessage() {
            const text = (this.draft || '').trim();
            if (!text || !this.activeTaskId || this.sending) return;

            this.sending = true;
            try {
                if (this.editingId !== null) {
                    const url = this.urls.update
                        .replace(':id', String(this.activeTaskId))
                        .replace(':msgId', String(this.editingId));
                    const res = await window.GappUI.HttpClient.patch(url, { commentaire: text });
                    const updated = res?.data;
                    if (updated) {
                        const idx = this.messages.findIndex((m) => Number(m.id) === Number(updated.id));
                        if (idx !== -1) {
                            this.messages.splice(idx, 1, updated);
                        }
                    }
                    this.editingId = null;
                    this.draft = '';
                } else {
                    const url = this.urls.store.replace(':id', String(this.activeTaskId));
                    const res = await window.GappUI.HttpClient.post(url, { commentaire: text });
                    if (res?.data) {
                        this.messages.push(res.data);
                    }
                    this.draft = '';
                    this.scrollToBottom();
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Impossible d’enregistrer le message.');
            } finally {
                this.sending = false;
            }
        },

        async deleteMessage(msg) {
            if (!msg?.can_delete || !this.activeTaskId || this.sending) return;
            const confirmed = await window.GappUI.Notifier.confirmDelete({
                title: 'Supprimer le message',
                text: 'Voulez-vous vraiment supprimer ce message ?',
            });
            if (!confirmed) return;

            this.sending = true;
            try {
                const url = this.urls.destroy
                    .replace(':id', String(this.activeTaskId))
                    .replace(':msgId', String(msg.id));
                await window.GappUI.HttpClient.delete(url);
                this.messages = this.messages.filter((m) => Number(m.id) !== Number(msg.id));
                if (Number(this.editingId) === Number(msg.id)) {
                    this.cancelEdit();
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Impossible de supprimer le message.');
            } finally {
                this.sending = false;
            }
        }
    };
};
</script>
@endonce
@endsection
