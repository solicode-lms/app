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
            'realisation_projet_id' => '',
            'dateDebut' => '',
            'cache_nombre_revisions' => 0,
            'tache_affectation_id' => '',
            'remarque_evaluateur' => '',
            'note' => '',
            'is_live_coding' => false,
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
        'typing' => route('realisationTaches.messages.typing', ['realisationTache' => ':id']),
        'pinFeedback' => route('realisationTaches.messages.pinFeedback', ['realisationTache' => ':id', 'message' => ':msgId']),
    ];
@endphp

@once
<style>
.gapp-typing-dots {
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.gapp-typing-dots span {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background-color: #28a745;
    animation: gappTypingBounce 1.2s infinite ease-in-out;
}
.gapp-typing-dots span:nth-child(2) {
    animation-delay: 0.2s;
}
.gapp-typing-dots span:nth-child(3) {
    animation-delay: 0.4s;
}
@keyframes gappTypingBounce {
    0%, 80%, 100% {
        transform: translateY(0);
        opacity: 0.4;
    }
    40% {
        transform: translateY(-4px);
        opacity: 1;
    }
}
</style>
@endonce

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
                 x-effect="syncState(isOpen, mode, entityId, form.tache_id, form.etat_realisation_tache_id, form.note, form.is_live_coding, form.remarque_evaluateur)">
                {{-- Colonne gauche : Formulaire (plein écran en création/masse, 7/12 en édition) --}}
                <div :class="mode === 'edit' ? 'col-12 col-lg-7' : 'col-12'">
                    <form id="{{ $modalIdPrefix }}-form"
                          class="crud-form custom-form"
                          @submit.prevent="cancelPendingAutoSave(); submit()"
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
                                <div class="form-group col-12 col-md-12" x-show="mode !== 'edit' && canEditField('tache_id')">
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
                                        :required="mode === 'create'"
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

                                <div class="col-12 mb-3" x-show="mode === 'edit'" x-cloak>
                                    <div class="bg-light border rounded px-3 py-2 small">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-1" style="gap: 6px;">
                                            <div class="font-weight-bold text-dark">
                                                <i class="fas fa-tasks text-info mr-1"></i>
                                                <span x-text="currentCachedItem()?.tache_display_title || currentCachedItem()?.tache_titre || '—'"></span>
                                                <template x-if="currentCachedItem()?.chapitre_url">
                                                    <a :href="currentCachedItem().chapitre_url"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="ml-1 text-info"
                                                       title="{{ __('Consulter le chapitre') }}">
                                                        <i class="fas fa-external-link-alt fa-xs"></i>
                                                    </a>
                                                </template>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                                <template x-if="currentCachedItem()?.tache_date_fin">
                                                    <span class="badge badge-light border"
                                                          :class="currentCachedItem()?.tache_deadline_is_late ? 'text-danger border-danger' : 'text-muted'">
                                                        <i class="far fa-calendar-alt mr-1"></i>
                                                        <span x-text="currentCachedItem().tache_date_fin"></span>
                                                    </span>
                                                </template>
                                                <template x-if="currentCachedItem()?.tache_bareme !== null && currentCachedItem()?.tache_bareme !== undefined">
                                                    <span class="badge badge-info">
                                                        <i class="fas fa-star fa-xs mr-1"></i>
                                                        {{ __('Barème :') }} <span x-text="currentCachedItem().tache_bareme"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center text-muted" style="gap: 12px;">
                                            <span>
                                                <i class="fas fa-project-diagram mr-1"></i>
                                                <strong>{{ __('Projet :') }}</strong>
                                                <span x-text="currentCachedItem()?.projet_titre || '—'"></span>
                                            </span>
                                            <span>
                                                <i class="fas fa-user mr-1"></i>
                                                <strong>{{ __('Apprenant :') }}</strong>
                                                <span x-text="currentCachedItem()?.apprenant_nom || '—'"></span>
                                            </span>
                                            <span class="d-inline-flex align-items-center flex-wrap" style="gap: 4px;">
                                                <i class="fas fa-users mr-1"></i>
                                                <strong>{{ __('Équipes :') }}</strong>
                                                <template x-if="(currentCachedItem()?.equipes_apprenant || []).length === 0">
                                                    <span>—</span>
                                                </template>
                                                <template x-for="eq in (currentCachedItem()?.equipes_apprenant || [])" :key="eq.id">
                                                    <span class="badge text-white"
                                                          :style="'background-color: ' + (eq.color || '#6c757d')"
                                                          x-text="eq.nom"></span>
                                                </template>
                                            </span>
                                        </div>
                                    </div>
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

                            @if($resolvedIsEvaluateur)
                                <h6 class="debut-groupe-title text-info">{{ __('Évaluation') }}</h6>
                                <hr class="debut-groupe-hr">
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

                        <div class="modal-footer px-0 pb-0 pt-3 mt-3 border-top d-flex justify-content-between align-items-center">
                            <div class="small text-muted">
                                <span x-show="mode === 'edit' && autoSaving" x-cloak>
                                    <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Enregistrement automatique...') }}
                                </span>
                                <span x-show="mode === 'edit' && !autoSaving && autoSavedLabel" x-cloak class="text-success">
                                    <i class="fas fa-check-circle mr-1"></i><span x-text="autoSavedLabel"></span>
                                </span>
                            </div>
                            <div class="d-flex align-items-center">
                                <button type="button" class="btn btn-default" @click="cancelPendingAutoSave(); close()">
                                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                                </button>
                                <button type="submit" class="btn btn-info ml-2" :disabled="submitting">
                                    <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                                    <i class="fas fa-save mr-1" x-show="!submitting"></i>
                                    <span x-text="mode === 'create' ? '{{ __('Core::msg.add') }}' : '{{ __('Core::msg.edit') }}'"></span>
                                </button>
                            </div>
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
                                <i class="fas fa-comments text-success mr-1"></i>
                                {{ __('Échanges sur la tâche') }}
                            </span>
                            <span class="badge badge-pill badge-light border" x-text="messages.length"></span>
                        </div>

                        <template x-if="pinnedFeedback">
                            <div class="bg-white border-bottom px-3 py-2 small d-flex align-items-start" style="gap: 6px;">
                                <i class="fas fa-thumbtack text-warning mt-1 flex-shrink-0"></i>
                                <div class="min-w-0">
                                    <span class="font-weight-bold text-info d-block" style="font-size: 0.72rem;">{{ __('Feedback principal formateur') }}</span>
                                    <span class="text-dark" style="word-break: break-word;" x-text="pinnedFeedback"></span>
                                </div>
                            </div>
                        </template>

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
                                                <div class="d-inline-flex align-items-center" style="gap: 4px;" x-show="msg.can_pin_feedback || msg.can_edit || msg.can_delete">
                                                    <template x-if="msg.can_pin_feedback">
                                                        <button type="button"
                                                                class="btn btn-xs btn-link p-0"
                                                                :class="msg.is_pinned_feedback ? 'text-warning' : 'text-muted'"
                                                                @click="pinFeedback(msg)"
                                                                :title="msg.is_pinned_feedback ? '{{ __('Retirer du feedback principal') }}' : '{{ __('Fixer comme feedback principal') }}'">
                                                            <i class="fas fa-thumbtack fa-xs"></i>
                                                        </button>
                                                    </template>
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

                                            <template x-if="msg.is_pinned_feedback">
                                                <div class="mb-1">
                                                    <span class="badge badge-warning text-dark" style="font-size: 0.65rem;">
                                                        <i class="fas fa-thumbtack mr-1"></i>{{ __('Feedback principal') }}
                                                    </span>
                                                </div>
                                            </template>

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

                            <template x-if="!loading && !errorMessage && typingUsers.length > 0">
                                <div class="d-flex justify-content-start mb-2">
                                    <div class="rounded px-3 py-1 bg-white shadow-sm text-muted small font-italic d-inline-flex align-items-center" style="gap: 6px;">
                                        <span class="gapp-typing-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                                        <span x-text="typingLabel()"></span>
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
                                    @input="onDraftInput()"
                                    @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); sendMessage(); }"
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
        cacheVersion: 0,
        autoSaving: false,
        autoSavedLabel: '',
        _autoSaveReady: false,
        _autoSaveTimer: null,
        _autoSaveArmTimer: null,
        _lastSavedSnapshot: '',
        _fetchingIds: {},
        _currentMode: 'create',
        _currentEntityId: null,
        _currentTacheId: '',
        _lastFilterSig: '',

        get parentModal() {
            const modalEl = this.$el?.closest('[data-gapp-modal]');
            const root = modalEl?.firstElementChild;
            return (root && window.Alpine) ? window.Alpine.$data(root) : null;
        },

        buildEditableSnapshot(formObj) {
            if (!formObj || typeof formObj !== 'object') return '';
            return JSON.stringify({
                etat_realisation_tache_id: formObj.etat_realisation_tache_id !== null && formObj.etat_realisation_tache_id !== undefined
                    ? String(formObj.etat_realisation_tache_id)
                    : '',
                note: formObj.note !== null && formObj.note !== undefined ? String(formObj.note) : '',
                is_live_coding: Boolean(formObj.is_live_coding),
                remarque_evaluateur: formObj.remarque_evaluateur !== null && formObj.remarque_evaluateur !== undefined
                    ? String(formObj.remarque_evaluateur)
                    : '',
            });
        },

        cancelPendingAutoSave() {
            clearTimeout(this._autoSaveTimer);
            clearTimeout(this._autoSaveArmTimer);
            this._autoSaveTimer = null;
            this._autoSaveArmTimer = null;
        },

        armAutoSave(delayMs = 150) {
            clearTimeout(this._autoSaveArmTimer);
            this._autoSaveArmTimer = setTimeout(() => {
                const parent = this.parentModal;
                if (!parent || !parent.isOpen || parent.mode !== 'edit' || Number(parent.entityId) !== Number(this._currentEntityId)) {
                    return;
                }
                this._lastSavedSnapshot = this.buildEditableSnapshot(parent.form);
                this._autoSaveReady = true;
            }, delayMs);
        },

        scheduleAutoSave() {
            clearTimeout(this._autoSaveTimer);
            this.autoSavedLabel = '';
            this._autoSaveTimer = setTimeout(() => {
                this.performAutoSave();
            }, 350);
        },

        async performAutoSave() {
            const parent = this.parentModal;
            if (!parent || !parent.isOpen || parent.mode !== 'edit' || !parent.entityId || parent.submitting || this.autoSaving) {
                return;
            }
            const updateUrl = parent.urls?.update;
            if (!updateUrl || !window.GappUI?.HttpClient) return;

            const currentSnap = this.buildEditableSnapshot(parent.form);
            if (currentSnap === this._lastSavedSnapshot) {
                return;
            }

            this.autoSaving = true;
            parent.errors = {};
            parent.generalError = '';

            try {
                const response = await window.GappUI.HttpClient.put(
                    updateUrl.replace(':id', String(parent.entityId)),
                    { ...parent.form }
                );
                const savedItem = response?.item || null;
                if (savedItem && savedItem.id) {
                    this.itemsCache[String(savedItem.id)] = savedItem;
                    this.cacheVersion++;
                }
                this._lastSavedSnapshot = this.buildEditableSnapshot(savedItem || parent.form);
                this.autoSavedLabel = '{{ __("Enregistré automatiquement") }}';

                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: {
                        entity: parent.entity,
                        channel: parent.channel,
                        item: savedItem,
                        mode: 'edit',
                        traitement_token: response?.traitement_token || null,
                    },
                }));
            } catch (error) {
                if (error?.isValidation && error.errors) {
                    parent.errors = error.errors;
                } else {
                    parent.generalError = error?.message || 'Erreur lors de l’enregistrement automatique.';
                    window.GappUI?.Notifier?.error(parent.generalError);
                }
            } finally {
                this.autoSaving = false;
            }
        },

        init() {
            const onOpen = (event) => {
                const detail = event.detail || {};
                if (detail.entity && detail.entity !== 'realisationTache') return;
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this.autoSaving = false;
                this.autoSavedLabel = '';
                this._lastSavedSnapshot = '';
                if (detail.item && detail.item.id) {
                    this.itemsCache[String(detail.item.id)] = detail.item;
                    this.cacheVersion++;
                }
            };
            window.addEventListener('gapp:open-edit', onOpen);
            window.addEventListener('gapp:open-create', () => {
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this._lastFilterSig = '';
            });
            window.addEventListener('gapp:open-bulk-edit', () => {
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this._lastFilterSig = '';
            });
        },

        syncState(isOpen, mode, entityId, formTacheId, formEtatId, formNote, formIsLiveCoding, formRemarqueEvaluateur) {
            const entityChanged = Number(entityId || 0) !== Number(this._currentEntityId || 0) || mode !== this._currentMode;
            this._currentMode = mode || 'create';
            this._currentEntityId = entityId || null;
            this._currentTacheId = String(formTacheId || '');

            if (!isOpen) {
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this.autoSaving = false;
                this.autoSavedLabel = '';
                this._lastSavedSnapshot = '';
                this._lastFilterSig = '';
                return;
            }

            if (entityChanged) {
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this.autoSavedLabel = '';
                this._lastSavedSnapshot = '';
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

            if ((!cached || !formateurId) && entityId && this.showUrl && !this._fetchingIds[String(entityId)]) {
                this._fetchingIds[String(entityId)] = true;
                window.GappUI.HttpClient.get(this.showUrl.replace(':id', String(entityId)))
                    .then((payload) => {
                        const loaded = payload?.item || payload;
                        if (loaded && loaded.id) {
                            this.itemsCache[String(loaded.id)] = loaded;
                            this.cacheVersion++;
                            this._lastFilterSig = '';
                            this.applyFormateurEtats(etatSelect, loaded.formateur_id, String(loaded.etat_realisation_tache_id || formEtatId || ''));
                            this.armAutoSave(180);
                        }
                    })
                    .catch(() => {})
                    .finally(() => {
                        delete this._fetchingIds[String(entityId)];
                    });
                return;
            }

            this.applyFormateurEtats(etatSelect, formateurId, String(formEtatId || ''));

            if (!this._autoSaveReady) {
                this.armAutoSave(180);
            } else {
                const parent = this.parentModal;
                if (parent) {
                    const snap = this.buildEditableSnapshot(parent.form);
                    if (snap !== this._lastSavedSnapshot) {
                        this.scheduleAutoSave();
                    }
                }
            }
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
            void this.cacheVersion;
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
        pinnedFeedback: '',
        _lastMessagesSig: '',
        typingUsers: [],
        draft: '',
        editingId: null,
        loading: false,
        sending: false,
        errorMessage: '',
        _pollTimer: null,
        _pollInFlight: false,
        _typingActive: false,
        _lastTypingSentAt: 0,
        _visibilityHandler: null,

        init() {
            this._visibilityHandler = () => {
                if (document.hidden) {
                    this.stopPolling();
                } else if (this.activeTaskId) {
                    this.fetchMessages(this.activeTaskId, { silent: true });
                    this.startPolling();
                }
            };
            document.addEventListener('visibilitychange', this._visibilityHandler);
        },

        destroy() {
            this.stopPolling();
            if (this._visibilityHandler) {
                document.removeEventListener('visibilitychange', this._visibilityHandler);
                this._visibilityHandler = null;
            }
            if (this._typingActive && this.activeTaskId) {
                this.sendTypingStatus(this.activeTaskId, false);
                this._typingActive = false;
                this._lastTypingSentAt = 0;
            }
        },

        syncTarget(taskId) {
            const nextId = taskId ? Number(taskId) : null;
            if (nextId === this.activeTaskId) return;

            const prevId = this.activeTaskId;
            this.stopPolling();
            if (this._typingActive && prevId) {
                this.sendTypingStatus(prevId, false);
            }

            this.activeTaskId = nextId;
            this.messages = [];
            this.pinnedFeedback = '';
            this._lastMessagesSig = '';
            this.typingUsers = [];
            this.draft = '';
            this.editingId = null;
            this.errorMessage = '';
            this._typingActive = false;
            this._lastTypingSentAt = 0;
            this._pollInFlight = false;

            if (nextId) {
                this.fetchMessages(nextId, { silent: false });
                if (!document.hidden) {
                    this.startPolling();
                }
            }
        },

        startPolling() {
            this.stopPolling();
            if (!this.activeTaskId || document.hidden) return;

            this._pollTimer = setInterval(() => {
                if (!this.activeTaskId || document.hidden || this._pollInFlight || this.sending) {
                    return;
                }
                this.fetchMessages(this.activeTaskId, { silent: true });
            }, 1000);
        },

        stopPolling() {
            if (this._pollTimer) {
                clearInterval(this._pollTimer);
                this._pollTimer = null;
            }
        },

        isNearBottom() {
            const container = this.$refs.messagesContainer;
            if (!container) return true;
            return (container.scrollHeight - container.scrollTop - container.clientHeight) <= 60;
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.messagesContainer;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },

        async fetchMessages(taskId, options = {}) {
            const silent = Boolean(options?.silent);
            if (!taskId || !this.urls.index) return;
            if (silent && (this._pollInFlight || this.sending || document.hidden)) return;

            if (silent) {
                this._pollInFlight = true;
            } else {
                this.loading = true;
                this.errorMessage = '';
            }

            try {
                const wasNearBottom = silent ? this.isNearBottom() : true;
                const res = await window.GappUI.HttpClient.get(this.urls.index.replace(':id', String(taskId)));
                if (this.activeTaskId !== taskId) return;

                const incomingMessages = Array.isArray(res?.data) ? res.data : [];
                const nextSig = JSON.stringify(incomingMessages);
                const messagesChanged = nextSig !== this._lastMessagesSig;
                if (messagesChanged) {
                    this._lastMessagesSig = nextSig;
                    this.messages = incomingMessages;
                }

                const incomingTyping = Array.isArray(res?.typing_users) ? res.typing_users : [];
                const prevTypingCount = this.typingUsers.length;
                if (JSON.stringify(incomingTyping) !== JSON.stringify(this.typingUsers)) {
                    this.typingUsers = incomingTyping;
                }

                const nextPinned = typeof res?.pinned_feedback === 'string' ? res.pinned_feedback : '';
                if (nextPinned !== this.pinnedFeedback) {
                    this.pinnedFeedback = nextPinned;
                }

                if (!silent || (wasNearBottom && (messagesChanged || (incomingTyping.length > 0 && prevTypingCount === 0)))) {
                    this.scrollToBottom();
                }
            } catch (error) {
                if (this.activeTaskId !== taskId) return;
                if (!silent) {
                    this.errorMessage = error?.message || 'Impossible de charger les messages.';
                }
            } finally {
                if (silent) {
                    this._pollInFlight = false;
                } else if (this.activeTaskId === taskId) {
                    this.loading = false;
                }
            }
        },

        onDraftInput() {
            if (!this.activeTaskId) return;
            const hasText = (this.draft || '').trim().length > 0;
            if (hasText) {
                const now = Date.now();
                if (!this._typingActive || (now - this._lastTypingSentAt) >= 1500) {
                    this._typingActive = true;
                    this._lastTypingSentAt = now;
                    this.sendTypingStatus(this.activeTaskId, true);
                }
            } else if (this._typingActive) {
                this._typingActive = false;
                this._lastTypingSentAt = 0;
                this.sendTypingStatus(this.activeTaskId, false);
            }
        },

        async sendTypingStatus(taskId, typing) {
            if (!taskId || !this.urls.typing || !window.GappUI?.HttpClient) return;
            try {
                await window.GappUI.HttpClient.post(
                    this.urls.typing.replace(':id', String(taskId)),
                    { typing: Boolean(typing) }
                );
            } catch (_) {
                // Indicateur de saisie best-effort
            }
        },

        typingLabel() {
            const names = (this.typingUsers || []).map((u) => u?.name).filter(Boolean);
            if (names.length === 0) return '';
            if (names.length === 1) {
                return names[0] + ' {{ __("est en train d’écrire...") }}';
            }
            return names.join(', ') + ' {{ __("sont en train d’écrire...") }}';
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
            if (this._typingActive && this.activeTaskId) {
                this._typingActive = false;
                this._lastTypingSentAt = 0;
                this.sendTypingStatus(this.activeTaskId, false);
            }
        },

        async sendMessage() {
            const rawDraft = (this.draft && this.draft.length > 0)
                ? this.draft
                : (this.$refs.chatInput?.value ?? '');
            const text = String(rawDraft).trim();
            if (!text || !this.activeTaskId || this.sending) return;

            if (this._typingActive) {
                this._typingActive = false;
                this._lastTypingSentAt = 0;
                this.sendTypingStatus(this.activeTaskId, false);
            }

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
                    this._lastMessagesSig = JSON.stringify(this.messages);
                    this.editingId = null;
                    this.draft = '';
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.value = '';
                    }
                } else {
                    const url = this.urls.store.replace(':id', String(this.activeTaskId));
                    const res = await window.GappUI.HttpClient.post(url, { commentaire: text });
                    if (res?.data) {
                        this.messages.push(res.data);
                    }
                    this._lastMessagesSig = JSON.stringify(this.messages);
                    this.draft = '';
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.value = '';
                    }
                    this.scrollToBottom();
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Impossible d’enregistrer le message.');
            } finally {
                this.sending = false;
            }
        },

        async pinFeedback(msg) {
            if (!msg?.can_pin_feedback || !this.activeTaskId || !this.urls.pinFeedback || this.sending) return;

            this.sending = true;
            try {
                const url = this.urls.pinFeedback
                    .replace(':id', String(this.activeTaskId))
                    .replace(':msgId', String(msg.id));
                const res = await window.GappUI.HttpClient.post(url, {});
                if (Array.isArray(res?.data)) {
                    this.messages = res.data;
                    this._lastMessagesSig = JSON.stringify(this.messages);
                }
                this.pinnedFeedback = typeof res?.pinned_feedback === 'string' ? res.pinned_feedback : '';
                window.GappUI?.Notifier?.success(
                    this.pinnedFeedback
                        ? '{{ __("Message fixé comme feedback principal.") }}'
                        : '{{ __("Feedback principal retiré.") }}'
                );
                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: {
                        entity: 'realisationTache',
                        item: res?.item || null,
                        mode: 'edit',
                    },
                }));
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Impossible de fixer ce feedback.');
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
                this._lastMessagesSig = JSON.stringify(this.messages);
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
