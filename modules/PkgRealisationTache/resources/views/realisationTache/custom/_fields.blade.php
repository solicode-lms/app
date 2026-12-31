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

    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-historiqueRealisationTache') ? [
            'channel' => $channel . '.historiqueRealisationTaches',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'historiqueRealisationTaches',
        ] : null),
    ]));

    $formModalConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'afterCreateAction' => count($resolvedHasMany) > 0 ? 'edit' : 'close',
        'editHasMany' => count($resolvedHasMany) > 0,
        'hasMany' => $resolvedHasMany,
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
            'is_rattrapage' => false,
        ],
        'urls' => [
            'store' => route('realisationTaches.store'),
            'update' => route('realisationTaches.update', ['realisationTache' => ':id']),
            'show' => route('realisationTaches.show', ['realisationTache' => ':id']),
            'bulkUpdate' => route('realisationTaches.bulkUpdate'),
            'dataCalcul' => route('realisationTaches.dataCalcul'),
        ],
    ];

    $chatService = app(\Modules\PkgRealisationTache\Services\CommentaireRealisationTacheService::class);
    $chatOptions = [
        'payloadField' => 'commentaire',
        'canManageRevision' => $chatService->canManageChatRevision(auth()->user()),
        'initialAutoRevision' => $chatService->getChatAutoRevisionPreference(auth()->user()),
    ];

    $chatUrls = [
        'index' => route('realisationTaches.messages.index', ['realisationTache' => ':id']),
        'store' => route('realisationTaches.messages.store', ['realisationTache' => ':id']),
        'update' => route('realisationTaches.messages.update', ['realisationTache' => ':id', 'message' => ':msgId']),
        'destroy' => route('realisationTaches.messages.destroy', ['realisationTache' => ':id', 'message' => ':msgId']),
        'typing' => route('realisationTaches.messages.typing', ['realisationTache' => ':id']),
        'pinFeedback' => route('realisationTaches.messages.pinFeedback', ['realisationTache' => ':id', 'message' => ':msgId']),
        'revisionPreference' => route('realisationTaches.chatRevisionPreference'),
        'passerEnRevision' => route('realisationTaches.messages.passerEnRevision', ['realisationTache' => ':id']),
    ];
@endphp

@section('realisationTache-form')
<x-ui.modal
    id="{{ $modalIdPrefix }}-form-modal"
    name="{{ $modalIdPrefix }}-form"
    :title="__('PkgRealisationTache::realisationTache.singular')"
    size="xl"
    :flush="true"
>
    <div data-gapp-form-modal-root
         x-data='entityFormModal(@json($formModalConfig))'
         x-cloak
         class="flex min-h-0 flex-1 flex-col"
         @keydown.ctrl.s.prevent="if (isOpen && activeTab === 'main' && !submitting) submit()"
         @keydown.meta.s.prevent="if (isOpen && activeTab === 'main' && !submitting) submit()">
        {{-- Onglets disponibles dès que l'entité existe (mode Édition) --}}
        <div class="aui-tabs shrink-0 px-5 pt-2" x-show="mode === 'edit'" x-cloak>
            <button type="button"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'main' }"
                    @click="activeTab = 'main'">
                <i class="fas fa-laptop-code mr-1.5"></i>
                <span>{{ __('PkgRealisationTache::realisationTache.singular') }}</span>
            </button>
            @can('index-historiqueRealisationTache')
            <button type="button"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'historiqueRealisationTaches' }"
                    @click="activeTab = 'historiqueRealisationTaches'">
                <i class="fas fa-history mr-1.5"></i>
                <span>{{ __('PkgRealisationTache::historiqueRealisationTache.plural') }}</span>
            </button>
            @endcan
        </div>

        {{-- Onglet principal : Formulaire + Chat WhatsApp --}}
        <div x-show="activeTab === 'main'"
             class="flex min-h-0 flex-1 flex-col"
             x-data="realisationTacheModalEnhancer({
                 prefix: '{{ $modalIdPrefix }}',
                 tachesMeta: @js($tachesMetaPayload),
                 etatsByFormateur: @js($etatsByFormateurPayload),
                 showUrl: @js($formModalConfig['urls']['show'])
             })"
             x-effect="syncState(isOpen, mode, entityId, form.tache_id, form.etat_realisation_tache_id, form.note, form.is_live_coding, form.is_rattrapage, form.remarque_evaluateur)">

            <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
                <div class="grid grid-cols-1 gap-5" :class="mode === 'edit' ? 'lg:grid-cols-12' : ''">
                    {{-- Colonne gauche : Formulaire (plein écran en création/masse, 7/12 en édition) --}}
                    <div :class="mode === 'edit' ? 'lg:col-span-7' : ''">
                        <form id="{{ $modalIdPrefix }}-form"
                              class="crud-form custom-form space-y-4"
                              @submit.prevent="cancelPendingAutoSave(); submit()"
                              novalidate>
                            <div class="rounded-lg border px-3.5 py-2.5 text-sm"
                                 style="background-color: var(--aui-status-danger-bg); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);"
                                 x-show="generalError"
                                 x-cloak
                                 x-text="generalError"></div>

                            <div class="flex items-start gap-2 rounded-lg border px-3.5 py-2.5 text-xs"
                                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-muted);"
                                 x-show="mode === 'bulk'"
                                 x-cloak>
                                <i class="fas fa-info-circle mt-0.5 shrink-0" style="color: var(--aui-brand);"></i>
                                <span>{{ __('Saisissez ou sélectionnez directement les valeurs à appliquer aux éléments choisis (chaque champ modifié est coché automatiquement).') }}</span>
                            </div>

                            {{-- Groupe : Informations générales --}}
                            <div class="space-y-3">
                                <h6 class="border-b pb-1.5 text-xs font-semibold uppercase tracking-wide"
                                    style="color: var(--aui-brand); border-color: var(--aui-border);">
                                    {{ __('Informations générales') }}
                                </h6>

                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <div class="md:col-span-12" x-show="mode !== 'edit' && canEditField('tache_id')">
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <label for="{{ $modalIdPrefix }}_tache_id" class="aui-label mb-0">
                                                {{ ucfirst(__('PkgCreationTache::tache.singular')) }}
                                                <span x-show="mode !== 'bulk'" style="color: var(--aui-status-danger-text);">*</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 text-xs"
                                                   style="color: var(--aui-text-muted);"
                                                   x-show="mode === 'bulk' && !isLocked('tache_id')"
                                                   x-cloak>
                                                <input type="checkbox"
                                                       class="aui-checkbox check-input"
                                                       value="tache_id"
                                                       x-model="bulkFields"
                                                       id="{{ $modalIdPrefix }}_bulk_field_tache_id"
                                                       title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                                                <span>{{ __('Appliquer') }}</span>
                                            </label>
                                        </div>
                                        <select
                                            id="{{ $modalIdPrefix }}_tache_id"
                                            name="tache_id"
                                            class="aui-select select2"
                                            :class="{ 'is-invalid': errors.tache_id }"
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
                                        <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" x-show="errors.tache_id" x-text="errors.tache_id?.[0]"></p>
                                    </div>

                                    {{-- Cartouche récapitulatif en mode édition --}}
                                    <div class="md:col-span-12" x-show="mode === 'edit'" x-cloak>
                                        <div class="space-y-2 rounded-lg border p-3 text-xs"
                                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5 text-sm font-semibold" style="color: var(--aui-text);">
                                                    <i class="fas fa-tasks" style="color: var(--aui-brand);"></i>
                                                    <span x-text="currentCachedItem()?.tache_display_title || currentCachedItem()?.tache_titre || '—'"></span>
                                                    <template x-if="currentCachedItem()?.chapitre_url">
                                                        <a :href="currentCachedItem().chapitre_url"
                                                           target="_blank"
                                                           rel="noopener"
                                                           class="ml-1 transition-opacity hover:opacity-80"
                                                           style="color: var(--aui-brand);"
                                                           title="{{ __('Consulter le chapitre') }}">
                                                            <i class="fas fa-external-link-alt text-xs"></i>
                                                        </a>
                                                    </template>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <template x-if="currentCachedItem()?.tache_date_fin">
                                                        <span class="aui-badge"
                                                              :class="currentCachedItem()?.tache_deadline_is_late ? 'aui-badge-danger' : 'aui-badge-neutral'">
                                                            <i class="far fa-calendar-alt mr-1"></i>
                                                            <span x-text="currentCachedItem().tache_date_fin"></span>
                                                        </span>
                                                    </template>
                                                    <template x-if="currentCachedItem()?.tache_bareme !== null && currentCachedItem()?.tache_bareme !== undefined">
                                                        <span class="aui-badge aui-badge-brand aui-tabular">
                                                            <i class="fas fa-star mr-1"></i>
                                                            {{ __('Barème :') }} <span x-text="currentCachedItem().tache_bareme"></span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5" style="color: var(--aui-text-muted);">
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
                                                <span class="inline-flex flex-wrap items-center gap-1">
                                                    <i class="fas fa-users mr-0.5"></i>
                                                    <strong>{{ __('Équipes :') }}</strong>
                                                    <template x-if="(currentCachedItem()?.equipes_apprenant || []).length === 0">
                                                        <span>—</span>
                                                    </template>
                                                    <template x-for="eq in (currentCachedItem()?.equipes_apprenant || [])" :key="eq.id">
                                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium text-white"
                                                              :style="{ backgroundColor: eq.color || 'var(--aui-text-muted)' }"
                                                              x-text="eq.nom"></span>
                                                    </template>
                                                </span>
                                            </div>
                                        </div>
                                        <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" x-show="errors.tache_id" x-text="errors.tache_id?.[0]"></p>
                                    </div>
                                </div>
                            </div>

                            {{-- Groupe : État --}}
                            <div class="space-y-3">
                                <h6 class="border-b pb-1.5 text-xs font-semibold uppercase tracking-wide"
                                    style="color: var(--aui-brand); border-color: var(--aui-border);">
                                    {{ __('État') }}
                                </h6>

                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <div class="md:col-span-6" x-show="canEditField('etat_realisation_tache_id')">
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <label for="{{ $modalIdPrefix }}_etat_realisation_tache_id" class="aui-label mb-0">
                                                {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}
                                                <span x-show="mode !== 'bulk'" style="color: var(--aui-status-danger-text);">*</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 text-xs"
                                                   style="color: var(--aui-text-muted);"
                                                   x-show="mode === 'bulk' && !isLocked('etat_realisation_tache_id')"
                                                   x-cloak>
                                                <input type="checkbox"
                                                       class="aui-checkbox check-input"
                                                       value="etat_realisation_tache_id"
                                                       x-model="bulkFields"
                                                       id="{{ $modalIdPrefix }}_bulk_field_etat_realisation_tache_id"
                                                       title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                                                <span>{{ __('Appliquer') }}</span>
                                            </label>
                                        </div>
                                        <select
                                            id="{{ $modalIdPrefix }}_etat_realisation_tache_id"
                                            name="etat_realisation_tache_id"
                                            class="aui-select select2 select2Color"
                                            :class="{ 'is-invalid': errors.etat_realisation_tache_id }"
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
                                        <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" x-show="errors.etat_realisation_tache_id" x-text="errors.etat_realisation_tache_id?.[0]"></p>
                                    </div>

                                    <div class="md:col-span-6" x-show="mode === 'edit'" x-cloak>
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <span class="aui-label mb-0">{{ __('Temps passé de travail') }}</span>
                                            <template x-if="currentCachedItem()?.temps_passe_en_cours">
                                                <span class="aui-badge aui-badge-success text-[10px]">
                                                    <i class="fas fa-circle mr-1 text-[7px]"></i>{{ __('En cours') }}
                                                </span>
                                            </template>
                                        </div>
                                        <div data-aui-task-work-duration
                                             class="flex min-h-[38px] items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm"
                                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                            <span class="inline-flex items-center gap-2 font-semibold aui-tabular" style="color: var(--aui-text);">
                                                <i class="far fa-clock" style="color: var(--aui-brand);"></i>
                                                <span x-text="currentCachedItem()?.temps_passe_humain || '0min'"></span>
                                            </span>
                                            <span class="text-xs"
                                                  style="color: var(--aui-text-muted);"
                                                  x-text="(currentCachedItem()?.temps_passe_sessions || 0) > 0
                                                      ? ((currentCachedItem()?.temps_passe_sessions === 1) ? '1 session' : currentCachedItem().temps_passe_sessions + ' sessions')
                                                      : '{{ __('Non démarrée') }}'"></span>
                                        </div>
                                    </div>

                                    <div class="md:col-span-6" x-show="canEditField('note') && hasBareme(mode)">
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <label for="{{ $modalIdPrefix }}_note" class="aui-label mb-0">
                                                {{ ucfirst(__('PkgRealisationTache::realisationTache.note')) }}
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 text-xs"
                                                   style="color: var(--aui-text-muted);"
                                                   x-show="mode === 'bulk'"
                                                   x-cloak>
                                                <input type="checkbox"
                                                       class="aui-checkbox check-input"
                                                       value="note"
                                                       x-model="bulkFields"
                                                       id="{{ $modalIdPrefix }}_bulk_field_note"
                                                       title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                                                <span>{{ __('Appliquer') }}</span>
                                            </label>
                                        </div>
                                        <input
                                            id="{{ $modalIdPrefix }}_note"
                                            name="note"
                                            type="number"
                                            step="0.25"
                                            min="0"
                                            :max="currentBareme() !== null ? currentBareme() : null"
                                            class="aui-input aui-tabular"
                                            :class="{ 'is-invalid': errors.note }"
                                            :readonly="isReadOnly('note')"
                                            :disabled="isLocked('note')"
                                            placeholder="{{ __('PkgRealisationTache::realisationTache.note') }}"
                                            x-model="form.note"
                                            @input="markBulkField('note')"
                                        >
                                        <p class="mt-1 text-xs gapp-note-bareme-hint" style="color: var(--aui-text-muted);" x-show="noteHintText()" x-text="noteHintText()"></p>
                                        <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" x-show="errors.note" x-text="errors.note?.[0]"></p>
                                    </div>

                                    <div class="md:col-span-6" x-show="canEditField('is_live_coding') && showLiveCodingField(mode)">
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <label for="{{ $modalIdPrefix }}_is_live_coding" class="aui-label mb-0">
                                                {{ ucfirst(__('PkgRealisationTache::realisationTache.is_live_coding')) }}
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 text-xs"
                                                   style="color: var(--aui-text-muted);"
                                                   x-show="mode === 'bulk'"
                                                   x-cloak>
                                                <input type="checkbox"
                                                       class="aui-checkbox check-input"
                                                       value="is_live_coding"
                                                       x-model="bulkFields"
                                                       id="{{ $modalIdPrefix }}_bulk_field_is_live_coding"
                                                       title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                                                <span>{{ __('Appliquer') }}</span>
                                            </label>
                                        </div>
                                        <label for="{{ $modalIdPrefix }}_is_live_coding"
                                               class="mt-1.5 inline-flex cursor-pointer items-center gap-2.5 text-sm"
                                               style="color: var(--aui-text);">
                                            <input
                                                type="checkbox"
                                                class="aui-switch"
                                                id="{{ $modalIdPrefix }}_is_live_coding"
                                                name="is_live_coding"
                                                :disabled="isLocked('is_live_coding') || isReadOnly('is_live_coding')"
                                                x-model="form.is_live_coding"
                                                @change="markBulkField('is_live_coding')"
                                            >
                                            <span x-text="form.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                        </label>
                                        <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" x-show="errors.is_live_coding" x-text="errors.is_live_coding?.[0]"></p>
                                    </div>

                                    <div class="md:col-span-6" x-show="canEditField('is_rattrapage')">
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <label for="{{ $modalIdPrefix }}_is_rattrapage" class="aui-label mb-0">
                                                {{ __('Passé par rattrapage') }}
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 text-xs"
                                                   style="color: var(--aui-text-muted);"
                                                   x-show="mode === 'bulk'"
                                                   x-cloak>
                                                <input type="checkbox"
                                                       class="aui-checkbox check-input"
                                                       value="is_rattrapage"
                                                       x-model="bulkFields"
                                                       id="{{ $modalIdPrefix }}_bulk_field_is_rattrapage"
                                                       title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                                                <span>{{ __('Appliquer') }}</span>
                                            </label>
                                        </div>
                                        <label for="{{ $modalIdPrefix }}_is_rattrapage"
                                               class="mt-1.5 inline-flex cursor-pointer items-center gap-2.5 text-sm"
                                               style="color: var(--aui-text);">
                                            <input
                                                type="checkbox"
                                                class="aui-switch"
                                                id="{{ $modalIdPrefix }}_is_rattrapage"
                                                name="is_rattrapage"
                                                :disabled="isLocked('is_rattrapage') || isReadOnly('is_rattrapage')"
                                                x-model="form.is_rattrapage"
                                                @change="markBulkField('is_rattrapage')"
                                            >
                                            <span x-text="form.is_rattrapage ? '{{ __('Oui (rattrapage)') }}' : '{{ __('Non (1er essai)') }}'"></span>
                                        </label>
                                        <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" x-show="errors.is_rattrapage" x-text="errors.is_rattrapage?.[0]"></p>
                                    </div>
                                </div>
                            </div>

                            @if($resolvedIsEvaluateur)
                                <div class="space-y-3">
                                    <h6 class="border-b pb-1.5 text-xs font-semibold uppercase tracking-wide"
                                        style="color: var(--aui-brand); border-color: var(--aui-border);">
                                        {{ __('Évaluation') }}
                                    </h6>
                                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                        <div class="md:col-span-12" x-show="canEditField('remarque_evaluateur')">
                                            <div class="mb-1 flex items-center justify-between gap-2">
                                                <label for="{{ $modalIdPrefix }}_remarque_evaluateur" class="aui-label mb-0">
                                                    {{ ucfirst(__('PkgRealisationTache::realisationTache.remarque_evaluateur')) }}
                                                </label>
                                                <label class="inline-flex items-center gap-1.5 text-xs"
                                                       style="color: var(--aui-text-muted);"
                                                       x-show="mode === 'bulk'"
                                                       x-cloak>
                                                    <input type="checkbox"
                                                           class="aui-checkbox check-input"
                                                           value="remarque_evaluateur"
                                                           x-model="bulkFields"
                                                           id="{{ $modalIdPrefix }}_bulk_field_remarque_evaluateur"
                                                           title="{{ __('Appliquer ce champ à tous les éléments sélectionnés') }}">
                                                    <span>{{ __('Appliquer') }}</span>
                                                </label>
                                            </div>
                                            <textarea
                                                id="{{ $modalIdPrefix }}_remarque_evaluateur"
                                                name="remarque_evaluateur"
                                                rows="4"
                                                class="aui-textarea richText"
                                                :class="{ 'is-invalid': errors.remarque_evaluateur }"
                                                :readonly="isReadOnly('remarque_evaluateur')"
                                                :disabled="isLocked('remarque_evaluateur')"
                                                x-model="form.remarque_evaluateur"
                                                @input="markBulkField('remarque_evaluateur')"
                                            ></textarea>
                                            <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" x-show="errors.remarque_evaluateur" x-text="errors.remarque_evaluateur?.[0]"></p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </form>
                    </div>

                    {{-- Colonne droite : Chat pédagogique (composant générique <x-ui.chat-thread>, mode Édition uniquement, hors <form>) --}}
                    <div class="lg:col-span-5" x-show="mode === 'edit'" x-cloak>
                        <x-ui.chat-thread
                            :title="__('Échanges sur la tâche')"
                            :urls="$chatUrls"
                            :options="$chatOptions"
                            target-expr="isOpen && mode === 'edit' ? entityId : null"
                        >
                            <x-slot:composerTop>
                                <template x-if="canManageRevision">
                                    <div class="mb-2 space-y-1.5" data-aui-chat-revision-controls>
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5"
                                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                            <label class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-medium"
                                                   style="color: var(--aui-text);">
                                                <input type="checkbox"
                                                       class="aui-switch"
                                                       data-aui-chat-revision-switch
                                                       :checked="chatAutoRevision"
                                                       :disabled="savingRevisionPref"
                                                       @change="toggleChatAutoRevision($event.target.checked)">
                                                <span>{{ __('Passer en « Révision nécessaire » à l’envoi') }}</span>
                                            </label>
                                            <template x-if="!canProposeRevision">
                                                <span class="text-[10px]" style="color: var(--aui-text-muted);">
                                                    {{ __('État non éligible / déjà en révision') }}
                                                </span>
                                            </template>
                                        </div>

                                        <template x-if="showRevisionProposal && canProposeRevision && !chatAutoRevision">
                                            <div data-aui-chat-revision-proposal
                                                 class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-xs"
                                                 style="border-color: var(--aui-status-amber-border); background-color: var(--aui-status-amber-soft); color: var(--aui-status-amber-text);">
                                                <span class="font-medium">
                                                    <i class="fas fa-redo mr-1"></i>{{ __('Passer cette tâche en « Révision nécessaire » ?') }}
                                                </span>
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-primary aui-btn-xs"
                                                            :disabled="applyingRevision"
                                                            @click="applyRevisionFromProposal()">
                                                        <i class="fas fa-check" x-show="!applyingRevision"></i>
                                                        <i class="fas fa-spinner fa-spin" x-show="applyingRevision" x-cloak></i>
                                                        <span>{{ __('Passer en révision') }}</span>
                                                    </button>
                                                    <button type="button"
                                                            class="aui-btn aui-btn-ghost aui-btn-xs"
                                                            @click="showRevisionProposal = false">
                                                        {{ __('Ignorer') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </x-slot:composerTop>
                        </x-ui.chat-thread>
                    </div>
                </div>
            </div>

            {{-- Pied fixe de modale (Ctrl + S + état auto-save) --}}
            <div class="aui-modal-footer justify-between">
                <div class="text-xs" style="color: var(--aui-text-muted);">
                    <span x-show="mode === 'edit' && autoSaving" x-cloak>
                        <i class="fas fa-spinner fa-spin mr-1" style="color: var(--aui-brand);"></i>{{ __('Enregistrement automatique...') }}
                    </span>
                    <span x-show="mode === 'edit' && !autoSaving && autoSavedLabel" x-cloak style="color: var(--aui-status-success-text);">
                        <i class="fas fa-check-circle mr-1"></i><span x-text="autoSavedLabel"></span>
                    </span>
                    <span x-show="mode !== 'edit' || (!autoSaving && !autoSavedLabel)" class="hidden sm:inline">
                        <kbd class="rounded border px-1.5 py-0.5 font-mono text-[10px]" style="border-color: var(--aui-border-strong);">Ctrl</kbd>
                        +
                        <kbd class="rounded border px-1.5 py-0.5 font-mono text-[10px]" style="border-color: var(--aui-border-strong);">S</kbd>
                        {{ __('pour enregistrer') }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="aui-btn aui-btn-secondary" @click="cancelPendingAutoSave(); close()">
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

        @can('index-historiqueRealisationTache')
        {{-- Onglet secondaire : Sous-CRUD imbriqué (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'historiqueRealisationTaches'"
             x-cloak
             class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
                @include('PkgRealisationTache::historiqueRealisationTache._index', [
                    'isMany' => true,
                    'channel' => $channel . '.historiqueRealisationTaches',
                    'modalIdPrefix' => $modalIdPrefix . '-historiqueRealisationTaches',
                    'includeModals' => false,
                    'lockedFields' => ['realisation_tache_id'],
                    'realisationTaches' => $realisationTaches ?? collect(),
                    'users' => $users ?? collect(),
                    'historiqueRealisationTachePermissions' => $historiqueRealisationTachePermissions ?? [],
                ])
            </div>

            <div class="aui-modal-footer justify-end">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Fermer') }}</span>
                </button>
            </div>
        </div>
        @endcan
    </div>
</x-ui.modal>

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
            const root = this.$el?.closest('[data-gapp-form-modal-root]');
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
                is_rattrapage: Boolean(formObj.is_rattrapage),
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
            window.addEventListener('realisation-tache:chat-revision-applied', (event) => {
                const detail = event.detail || {};
                const targetId = Number(detail.id || detail.item?.id || 0);
                if (!targetId || Number(this._currentEntityId || 0) !== targetId) {
                    return;
                }
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;

                if (detail.item && detail.item.id) {
                    this.itemsCache[String(detail.item.id)] = detail.item;
                    this.cacheVersion++;
                }

                const nextEtatId = detail.etat_realisation_tache_id ?? detail.item?.etat_realisation_tache_id;
                const parent = this.parentModal;
                if (parent && parent.mode === 'edit' && nextEtatId) {
                    parent.form.etat_realisation_tache_id = Number(nextEtatId);
                    if (parent.initialForm && typeof parent.initialForm === 'object') {
                        parent.initialForm.etat_realisation_tache_id = Number(nextEtatId);
                    }
                    const etatSelect = document.getElementById(this.prefix + '_etat_realisation_tache_id');
                    const formEl = etatSelect?.closest('form') || parent.$el;
                    if (formEl && window.GappUI?.Select2Adapter) {
                        window.GappUI.Select2Adapter.syncFromForm(formEl, parent.form, 'select.select2:not([data-gapp-filter])');
                    }
                    this._lastFilterSig = '';
                    this._lastSavedSnapshot = this.buildEditableSnapshot(parent.form);
                    this.autoSavedLabel = '{{ __("État passé en Révision nécessaire") }}';
                    this.armAutoSave(180);
                }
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

</script>
@endonce
@endsection
