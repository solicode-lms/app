@extends('PkgRealisationTache::realisationTache._fields')

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $lockedFields = $lockedFields ?? [];
    $tachesMetaPayload = $tachesMeta ?? [];
    $etatsByFormateurPayload = $etatsByFormateur
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateur();
    $activeFormateurId = auth()->user()?->formateur?->id
        ? (int) auth()->user()->formateur->id
        : null;
    $resolvedIsEvaluateur = $isEvaluateur
        ?? (bool) (auth()->user() && auth()->user()->hasRole(\Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE));

    $resolvedHasMany = array_values(array_filter([
        (auth()->user()?->can('index-historiqueRealisationTache') ? [
            'channel' => $channel . '.historiqueRealisationTaches',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'historiqueRealisationTaches',
        ] : null),
        (auth()->user()?->can('index-realisationUaProjet') ? [
            'channel' => $channel . '.realisationUaProjets',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'realisationUaProjets',
        ] : null),
        (auth()->user()?->can('index-realisationUaPrototype') ? [
            'channel' => $channel . '.realisationUaPrototypes',
            'foreignKey' => 'realisation_tache_id',
            'tab' => 'realisationUaPrototypes',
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
    $canSendBulkMessage = $chatService->canSendBulkMessage(auth()->user(), true);
    $chatOptions = [
        'payloadField' => 'commentaire',
        'canManageRevision' => $chatService->canManageChatRevision(auth()->user()),
        'initialAutoRevision' => $chatService->getChatAutoRevisionPreference(auth()->user()),
    ];

    $chatUrls = [
        'index' => route('realisationTaches.messages.index', ['realisationTache' => ':id']),
        'store' => route('realisationTaches.messages.store', ['realisationTache' => ':id']),
        'bulkIndex' => route('realisationTaches.messages.bulkIndex'),
        'bulkStore' => route('realisationTaches.messages.bulkStore'),
        'bulkUpdate' => route('realisationTaches.messages.bulkUpdate'),
        'bulkDestroy' => route('realisationTaches.messages.bulkDestroy'),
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
        <div class="aui-tabs shrink-0 px-5 pt-2" role="tablist" x-show="mode === 'edit'" x-cloak>
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'main' }"
                    :aria-selected="(activeTab === 'main').toString()"
                    @click="activeTab = 'main'">
                <i class="fas fa-laptop-code text-xs"></i>
                <span>{{ __('PkgRealisationTache::realisationTache.singular') }}</span>
            </button>
            @can('index-historiqueRealisationTache')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    :class="{ 'is-active': activeTab === 'historiqueRealisationTaches' }"
                    :aria-selected="(activeTab === 'historiqueRealisationTaches').toString()"
                    @click="activeTab = 'historiqueRealisationTaches'">
                <i class="fas fa-history text-xs"></i>
                <span>{{ __('PkgRealisationTache::historiqueRealisationTache.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaProjet')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    x-show="isRealisationTacheUaTabVisible(@js($tachesMetaPayload), form.tache_id, 'projet')"
                    :class="{ 'is-active': activeTab === 'realisationUaProjets' }"
                    :aria-selected="(activeTab === 'realisationUaProjets').toString()"
                    @click="activeTab = 'realisationUaProjets'">
                <i class="fas fa-cogs text-xs"></i>
                <span>{{ __('PkgApprentissage::realisationUaProjet.plural') }}</span>
            </button>
            @endcan
            @can('index-realisationUaPrototype')
            <button type="button"
                    role="tab"
                    class="aui-tab"
                    x-show="isRealisationTacheUaTabVisible(@js($tachesMetaPayload), form.tache_id, 'prototype')"
                    :class="{ 'is-active': activeTab === 'realisationUaPrototypes' }"
                    :aria-selected="(activeTab === 'realisationUaPrototypes').toString()"
                    @click="activeTab = 'realisationUaPrototypes'">
                <i class="fas fa-cog text-xs"></i>
                <span>{{ __('PkgApprentissage::realisationUaPrototype.plural') }}</span>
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
                 activeFormateurId: @js($activeFormateurId),
                 showUrl: @js($formModalConfig['urls']['show']),
                 canSendBulkMessage: @js($canSendBulkMessage),
                 bulkMessageIndexUrl: @js($chatUrls['bulkIndex']),
                 bulkMessageUrl: @js($chatUrls['bulkStore']),
                 bulkMessageUpdateUrl: @js($chatUrls['bulkUpdate']),
                 bulkMessageDestroyUrl: @js($chatUrls['bulkDestroy'])
             })"
             x-effect="syncState(isOpen, mode, entityId, form.tache_id, form.etat_realisation_tache_id, form.note, form.is_live_coding, form.is_rattrapage, form.remarque_evaluateur)">

            <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
                <div class="grid grid-cols-1 gap-5" :class="(mode === 'edit' || (mode === 'bulk' && canSendBulkMessage)) ? 'lg:grid-cols-12' : ''">
                    {{-- Colonne gauche : Formulaire (plein écran en création, 7/12 en édition ou masse formateur) --}}
                    <div :class="(mode === 'edit' || (mode === 'bulk' && canSendBulkMessage)) ? 'lg:col-span-7' : ''">
                        <form id="{{ $modalIdPrefix }}-form"
                              class="crud-form custom-form space-y-4"
                              @submit.prevent="cancelPendingAutoSave(); submit()"
                              novalidate>
                            <div class="rounded-lg border px-3.5 py-2.5 text-sm"
                                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);"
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
                                                <div class="flex min-w-0 items-center gap-2 text-sm font-semibold" style="color: var(--aui-text);">
                                                    <template x-if="currentCachedItem()?.tache_number !== null && currentCachedItem()?.tache_number !== undefined">
                                                        <span class="inline-flex h-5 min-w-[1.5rem] shrink-0 items-center justify-center rounded-md border px-1 text-[11px] font-semibold aui-tabular"
                                                              style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text-secondary);"
                                                              x-text="currentCachedItem().tache_number"></span>
                                                    </template>
                                                    <template x-if="currentCachedItem()?.chapitre_url">
                                                        <a :href="currentCachedItem().chapitre_url"
                                                           target="_blank"
                                                           rel="noopener"
                                                           data-aui-tache-tutorial-link
                                                           class="group inline hover:underline"
                                                           style="color: var(--aui-text);"
                                                           title="{{ __('Ouvrir le tutoriel dans un nouvel onglet') }}">
                                                            <span x-text="currentCachedItem()?.tache_display_title || currentCachedItem()?.tache_titre || '—'"></span>
                                                            <i class="fas fa-external-link-alt ml-1.5 text-[10px] opacity-65 transition-opacity group-hover:opacity-100"
                                                               style="color: var(--aui-brand);"></i>
                                                        </a>
                                                    </template>
                                                    <template x-if="!currentCachedItem()?.chapitre_url">
                                                        <span x-text="currentCachedItem()?.tache_display_title || currentCachedItem()?.tache_titre || '—'"></span>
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
                                                        <span class="aui-syscolor-badge text-[10px]"
                                                              :data-syscolor="eq.color_slug || $store.activeUi.sysColorSlug(eq.color)"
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
                                        <p class="mt-1 text-xs"
                                           style="color: var(--aui-text-muted);"
                                           x-show="mode === 'bulk' && bulkHasMultipleFormateurs"
                                           x-cloak>
                                            <i class="fas fa-info-circle mr-1" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Plusieurs formateurs de projet sélectionnés : l’état équivalent du formateur de chaque projet sera appliqué automatiquement.') }}</span>
                                        </p>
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
                                        <template x-if="mode === 'edit' && hasUaEvaluation()">
                                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
                                                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                                <span class="aui-tabular font-semibold" style="color: var(--aui-text);"
                                                      x-text="(form.note !== null && form.note !== undefined && form.note !== '' ? Number(form.note).toFixed(2) : '—') + (currentBareme() !== null ? ' / ' + currentBareme().toFixed(2) : '')"></span>
                                                <button type="button"
                                                        class="aui-btn aui-btn-soft aui-btn-xs"
                                                        @click="if (parentModal) { parentModal.activeTab = isPrototypeEvaluation() ? 'realisationUaPrototypes' : 'realisationUaProjets'; }">
                                                    <i class="fas fa-cogs text-[10px]"></i>
                                                    <span x-text="isPrototypeEvaluation() ? '{{ __('Évaluer UA Prototype') }}' : '{{ __('Évaluer UA Projet') }}'"></span>
                                                </button>
                                            </div>
                                        </template>
                                        <template x-if="!(mode === 'edit' && hasUaEvaluation())">
                                            <div>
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
                                            </div>
                                        </template>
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

                    @if($canSendBulkMessage)
                    {{-- Colonne droite : Communication en masse du formateur vers les apprenants cochés (hors <form>) --}}
                    <div class="lg:col-span-5" x-show="mode === 'bulk'" x-cloak data-aui-bulk-chat-panel>
                        <div class="flex h-full min-h-[420px] max-h-[68vh] flex-col overflow-hidden rounded-xl border"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                            {{-- En-tête du panneau --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-2.5"
                                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                <div class="flex items-center gap-2 text-xs font-semibold" style="color: var(--aui-text);">
                                    <i class="fas fa-comments" style="color: var(--aui-brand);"></i>
                                    <span>{{ __('Message aux apprenants sélectionnés') }}</span>
                                </div>
                                <span class="aui-badge aui-badge-brand aui-tabular text-[11px]"
                                      x-text="bulkTaskCount() + ' {{ __('tâche(s)') }} · ' + bulkRecipients.length + ' {{ __('apprenant(s)') }}'"></span>
                            </div>

                            {{-- Aperçu compact des destinataires --}}
                            <div class="border-b px-3.5 py-2"
                                 style="border-color: var(--aui-border); background-color: var(--aui-surface);"
                                 x-show="bulkRecipients.length > 0">
                                <div class="flex flex-wrap items-center gap-1">
                                    <template x-for="(name, idx) in bulkRecipients.slice(0, 6)" :key="idx">
                                        <span class="aui-badge aui-badge-neutral text-[10px]" x-text="name"></span>
                                    </template>
                                    <template x-if="bulkRecipients.length > 6">
                                        <span class="aui-badge aui-badge-brand text-[10px]"
                                              x-text="'+' + (bulkRecipients.length - 6) + ' {{ __('autres') }}'"></span>
                                    </template>
                                </div>
                            </div>

                            {{-- Alerte si la sélection inclut des projets d'un autre formateur --}}
                            <div class="border-b px-3.5 py-2 text-xs"
                                 style="background-color: var(--aui-status-warning-soft); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);"
                                 x-show="!canBulkMessageSelection()"
                                 x-cloak>
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <span>{{ __('Certaines tâches cochées appartiennent à un autre formateur : vous ne pouvez communiquer en masse qu’avec les apprenants de vos propres projets.') }}</span>
                            </div>

                            {{-- Historique des messages envoyés en masse sur la sélection --}}
                            <div class="flex-1 space-y-2.5 overflow-y-auto p-3.5" style="background-color: var(--aui-surface-subtle);">
                                <template x-if="bulkMessagesLoading">
                                    <div class="flex h-full min-h-[140px] items-center justify-center gap-2 text-xs"
                                         style="color: var(--aui-text-muted);">
                                        <i class="fas fa-spinner fa-spin" style="color: var(--aui-brand);"></i>
                                        <span>{{ __('Chargement des messages de groupe…') }}</span>
                                    </div>
                                </template>

                                <template x-if="!bulkMessagesLoading && bulkSentMessages.length === 0">
                                    <div class="flex h-full min-h-[160px] flex-col items-center justify-center text-center text-xs"
                                         style="color: var(--aui-text-muted);">
                                        <i class="far fa-paper-plane mb-2 text-xl opacity-50"></i>
                                        <p class="max-w-[260px]">
                                            {{ __('Rédigez un message ci-dessous pour l’envoyer dans le fil de discussion de chaque tâche cochée.') }}
                                        </p>
                                    </div>
                                </template>

                                <template x-for="(sent, idx) in bulkSentMessages" :key="(sent.message_ids || []).join('-') + '-' + idx">
                                    <div class="ml-auto max-w-[94%] rounded-xl border px-3 py-2 text-xs shadow-xs"
                                         :style="bulkEditingIndex === idx
                                             ? { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-brand)', color: 'var(--aui-text)' }
                                             : { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-border)', color: 'var(--aui-text)' }">
                                        <p class="whitespace-pre-wrap break-words leading-relaxed" x-text="sent.commentaire"></p>
                                        <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[10px]" style="color: var(--aui-text-muted);">
                                            <span>
                                                <i class="fas fa-check-double mr-1" style="color: var(--aui-status-success-text);"></i>
                                                <span x-text="sent.summary"></span>
                                                <template x-if="sent.is_edited">
                                                    <span class="ml-1 italic">({{ __('modifié') }})</span>
                                                </template>
                                            </span>
                                            <div class="inline-flex items-center gap-1.5">
                                                <span x-text="sent.time_label"></span>
                                                <template x-if="Array.isArray(sent.message_ids) && sent.message_ids.length > 0 && canBulkMessageSelection()">
                                                    <span class="inline-flex items-center gap-1">
                                                        <button type="button"
                                                                class="rounded px-1 py-0.5 transition-colors hover:bg-[var(--aui-surface-hover)]"
                                                                style="color: var(--aui-brand);"
                                                                data-aui-bulk-chat-edit
                                                                :disabled="bulkMessageSending || sent.deleting"
                                                                @click="startEditBulkMessage(idx)"
                                                                title="{{ __('Modifier ce message sur toutes les tâches') }}">
                                                            <i class="fas fa-pen text-[10px]"></i>
                                                        </button>
                                                        <button type="button"
                                                                class="rounded px-1 py-0.5 transition-colors hover:bg-[var(--aui-surface-hover)]"
                                                                style="color: var(--aui-status-danger-text);"
                                                                data-aui-bulk-chat-delete
                                                                :disabled="bulkMessageSending || sent.deleting"
                                                                @click="deleteBulkMessage(idx)"
                                                                title="{{ __('Supprimer ce message sur toutes les tâches') }}">
                                                            <i class="fas fa-spinner fa-spin text-[10px]" x-show="sent.deleting" x-cloak></i>
                                                            <i class="fas fa-trash-alt text-[10px]" x-show="!sent.deleting"></i>
                                                        </button>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Zone d'erreur + Switch révision + Compositeur --}}
                            <div class="space-y-2 border-t p-3"
                                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                <div class="rounded-lg border px-2.5 py-1.5 text-xs"
                                     style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);"
                                     x-show="bulkMessageError"
                                     x-cloak
                                     x-text="bulkMessageError"></div>

                                <div class="flex items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-[11px]"
                                     style="border-color: var(--aui-brand); background-color: var(--aui-brand-soft); color: var(--aui-text);"
                                     x-show="bulkEditingIndex !== null"
                                     x-cloak>
                                    <span class="font-medium">
                                        <i class="fas fa-pen mr-1" style="color: var(--aui-brand);"></i>
                                        {{ __('Modification du message en masse') }}
                                    </span>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-xs"
                                            @click="cancelEditBulkMessage()">
                                        <i class="fas fa-times"></i>
                                        <span>{{ __('Annuler') }}</span>
                                    </button>
                                </div>

                                <div class="rounded-lg border px-2.5 py-1.5"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                     x-show="bulkEditingIndex === null">
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-medium"
                                           style="color: var(--aui-text);">
                                        <input type="checkbox"
                                               class="aui-switch"
                                               data-aui-bulk-chat-revision-switch
                                               x-model="bulkMessageSetRevision"
                                               :disabled="bulkMessageSending || !canBulkMessageSelection()">
                                        <span>{{ __('Passer les tâches éligibles en « Révision nécessaire »') }}</span>
                                    </label>
                                </div>

                                <textarea
                                    rows="3"
                                    class="aui-textarea text-xs"
                                    data-aui-bulk-chat-input
                                    x-ref="bulkChatInput"
                                    placeholder="{{ __('Écrire un message pour les apprenants sélectionnés…') }}"
                                    x-model="bulkMessageDraft"
                                    :disabled="bulkMessageSending || !canBulkMessageSelection()"
                                    @keydown.ctrl.enter.prevent="submitBulkMessage()"
                                    @keydown.meta.enter.prevent="submitBulkMessage()"
                                    @keydown.escape="if (bulkEditingIndex !== null) cancelEditBulkMessage()"
                                ></textarea>

                                <div class="flex items-center justify-between gap-2">
                                    <span class="hidden text-[10px] sm:inline" style="color: var(--aui-text-muted);">
                                        <kbd class="rounded border px-1 py-0.5 font-mono text-[9px]" style="border-color: var(--aui-border-strong);">Ctrl</kbd>
                                        +
                                        <kbd class="rounded border px-1 py-0.5 font-mono text-[9px]" style="border-color: var(--aui-border-strong);">Entrée</kbd>
                                    </span>
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-sm ml-auto"
                                            data-aui-bulk-chat-send
                                            :disabled="bulkMessageSending || !bulkMessageDraft.trim() || !canBulkMessageSelection()"
                                            @click="submitBulkMessage()">
                                        <i class="fas fa-spinner fa-spin" x-show="bulkMessageSending" x-cloak></i>
                                        <i :class="bulkEditingIndex !== null ? 'fas fa-save' : 'fas fa-paper-plane'" x-show="!bulkMessageSending"></i>
                                        <span x-text="bulkEditingIndex !== null ? '{{ __('Enregistrer la modification') }}' : '{{ __('Envoyer à la sélection') }}'"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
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

        @can('index-realisationUaProjet')
        {{-- Onglet secondaire : Évaluation UA Projet (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationUaProjets'"
             x-cloak
             class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
                @include('PkgApprentissage::realisationUaProjet._index', [
                    'isMany' => true,
                    'channel' => $channel . '.realisationUaProjets',
                    'modalIdPrefix' => $modalIdPrefix . '-realisationUaProjets',
                    'includeModals' => false,
                    'lockedFields' => ['realisation_tache_id'],
                    'realisationTaches' => $realisationTaches ?? collect(),
                    'realisationUas' => $realisationUas ?? collect(),
                    'realisationUaProjetPermissions' => $realisationUaProjetPermissions ?? ($permissions ?? []),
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

        @can('index-realisationUaPrototype')
        {{-- Onglet secondaire : Évaluation UA Prototype (hors <form> pour HTML valide) --}}
        <div x-show="mode === 'edit' && activeTab === 'realisationUaPrototypes'"
             x-cloak
             class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
                @include('PkgApprentissage::realisationUaPrototype._index', [
                    'isMany' => true,
                    'channel' => $channel . '.realisationUaPrototypes',
                    'modalIdPrefix' => $modalIdPrefix . '-realisationUaPrototypes',
                    'includeModals' => false,
                    'lockedFields' => ['realisation_tache_id'],
                    'realisationTaches' => $realisationTaches ?? collect(),
                    'realisationUas' => $realisationUas ?? collect(),
                    'reponseQcms' => $reponseQcms ?? collect(),
                    'realisationUaPrototypePermissions' => $realisationUaPrototypePermissions ?? ($permissions ?? []),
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
        activeFormateurId: cfg?.activeFormateurId ? String(cfg.activeFormateurId) : null,
        showUrl: cfg?.showUrl || '',
        canSendBulkMessage: Boolean(cfg?.canSendBulkMessage),
        bulkMessageIndexUrl: cfg?.bulkMessageIndexUrl || '',
        bulkMessageUrl: cfg?.bulkMessageUrl || '',
        bulkMessageUpdateUrl: cfg?.bulkMessageUpdateUrl || '',
        bulkMessageDestroyUrl: cfg?.bulkMessageDestroyUrl || '',
        itemsCache: {},
        cacheVersion: 0,
        bulkFormateurIds: [],
        bulkHasMultipleFormateurs: false,
        bulkSelectionVersion: 0,
        bulkRecipients: [],
        bulkMessageDraft: '',
        bulkMessageSetRevision: false,
        bulkMessageSending: false,
        bulkMessagesLoading: false,
        bulkMessageError: '',
        bulkEditingIndex: null,
        bulkSentMessages: [],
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
        _optionsTimer: null,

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
            const isForCurrentChannel = (detail) => {
                if (detail.entity && detail.entity !== 'realisationTache') return false;
                const parentChannel = this.parentModal?.channel;
                if (detail.channel && parentChannel && detail.channel !== parentChannel) return false;
                return true;
            };

            const onOpen = (event) => {
                const detail = event.detail || {};
                if (!isForCurrentChannel(detail)) return;
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this.autoSaving = false;
                this.autoSavedLabel = '';
                this._lastSavedSnapshot = '';
                this.bulkFormateurIds = [];
                this.bulkHasMultipleFormateurs = false;
                if (detail.item && detail.item.id) {
                    this.itemsCache[String(detail.item.id)] = detail.item;
                    this.cacheVersion++;
                }
            };
            window.addEventListener('gapp:open-edit', onOpen);
            window.addEventListener('gapp:parent-note-synced', (event) => {
                const detail = event.detail || {};
                const parentChannel = this.parentModal?.channel;
                if (detail.channel && parentChannel && detail.channel !== parentChannel) return;
                const rtId = Number(detail.id || this._currentEntityId || 0);
                if (!rtId || !this.showUrl || !window.GappUI?.HttpClient) return;
                window.GappUI.HttpClient.get(this.showUrl.replace(':id', String(rtId)))
                    .then((payload) => {
                        const loaded = payload?.item || payload;
                        if (loaded && loaded.id) {
                            this.itemsCache[String(loaded.id)] = loaded;
                            this.cacheVersion++;
                            if (this.parentModal && Number(this.parentModal.entityId) === Number(loaded.id)) {
                                this.parentModal.form.note = loaded.note ?? '';
                                this._lastSavedSnapshot = this.buildEditableSnapshot(this.parentModal.form);
                            }
                            const crudEl = document.getElementById('{{ $channelSlug }}-crud');
                            const grid = (crudEl && window.Alpine) ? window.Alpine.$data(crudEl) : null;
                            if (grid && typeof grid.fetchItems === 'function') {
                                grid.lastVersion = null;
                                grid.fetchItems(false, { silent: true }).catch(() => {});
                            }
                        }
                    })
                    .catch(() => {});
            });
            window.addEventListener('gapp:open-create', (event) => {
                const detail = event.detail || {};
                if (!isForCurrentChannel(detail)) return;
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this._lastFilterSig = '';
                this.bulkFormateurIds = [];
                this.bulkHasMultipleFormateurs = false;
            });
            window.addEventListener('gapp:open-bulk-edit', (event) => {
                const detail = event.detail || {};
                if (!isForCurrentChannel(detail)) return;
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this._lastFilterSig = '';

                const rawItems = Array.isArray(detail.items) ? detail.items : [];
                rawItems.forEach((it) => {
                    if (it && it.id !== undefined && it.id !== null) {
                        this.itemsCache[String(it.id)] = it;
                    }
                });
                if (rawItems.length > 0) {
                    this.cacheVersion++;
                }

                this.bulkFormateurIds = this.resolveBulkFormateurIds(detail.ids || [], rawItems);
                this.bulkHasMultipleFormateurs = this.bulkFormateurIds.length > 1;
                this.bulkRecipients = this.resolveBulkRecipients(detail.ids || [], rawItems);
                this.bulkMessageDraft = '';
                this.bulkMessageSetRevision = false;
                this.bulkMessageError = '';
                this.bulkEditingIndex = null;
                this.bulkSentMessages = [];
                this.bulkSelectionVersion++;
                this.loadBulkMessages(detail.ids || []);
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

        resolveBulkRecipients(ids = [], items = []) {
            const names = [];
            const seen = new Set();
            const byId = new Map();
            (Array.isArray(items) ? items : []).forEach((it) => {
                if (it && it.id !== undefined && it.id !== null) {
                    byId.set(String(it.id), it);
                }
            });
            const sourceIds = (Array.isArray(ids) && ids.length > 0)
                ? ids.map(String)
                : Array.from(byId.keys());

            sourceIds.forEach((idKey) => {
                const item = byId.get(idKey) || this.itemsCache[idKey] || null;
                const appKey = item?.apprenant_id ? String(item.apprenant_id) : (item?.apprenant_nom || '');
                const label = (item?.apprenant_nom || '').trim();
                if (label && label !== '—' && !seen.has(appKey || label)) {
                    seen.add(appKey || label);
                    names.push(label);
                }
            });

            return names;
        },

        bulkTaskCount() {
            const ids = this.parentModal?.bulkIds;
            return Array.isArray(ids) ? ids.length : 0;
        },

        canBulkMessageSelection() {
            if (!this.canSendBulkMessage || !this.activeFormateurId) {
                return false;
            }
            if (this.bulkFormateurIds.length === 0) {
                return this.bulkTaskCount() > 0;
            }
            return this.bulkFormateurIds.every((fId) => String(fId) === String(this.activeFormateurId));
        },

        async loadBulkMessages(ids = []) {
            if (!this.canSendBulkMessage || !this.bulkMessageIndexUrl || !Array.isArray(ids) || ids.length === 0) {
                return;
            }
            if (!this.canBulkMessageSelection()) {
                return;
            }
            this.bulkMessagesLoading = true;
            this.bulkMessageError = '';
            try {
                const res = await window.GappUI.HttpClient.post(this.bulkMessageIndexUrl, {
                    realisationTache_ids: ids,
                });
                const rows = Array.isArray(res?.data) ? res.data : [];
                this.bulkSentMessages = rows.map((row) => ({
                    message_ids: Array.isArray(row.message_ids) ? row.message_ids : [],
                    commentaire: String(row.commentaire || ''),
                    summary: `${Number(row.sent_tasks_count || 0)} tâche(s) · ${Number(row.recipients_count || 0)} apprenant(s)`,
                    time_label: String(row.time_label || ''),
                    is_edited: Boolean(row.is_edited),
                    deleting: false,
                }));
            } catch (_) {
                // Silencieux : ne bloque pas l'édition en masse si aucun message commun
            } finally {
                this.bulkMessagesLoading = false;
            }
        },

        startEditBulkMessage(idx) {
            const target = this.bulkSentMessages[idx];
            if (!target || !Array.isArray(target.message_ids) || target.message_ids.length === 0) {
                return;
            }
            this.bulkEditingIndex = idx;
            this.bulkMessageDraft = target.commentaire || '';
            this.bulkMessageError = '';
            this.$nextTick(() => {
                this.$refs.bulkChatInput?.focus();
            });
        },

        cancelEditBulkMessage() {
            this.bulkEditingIndex = null;
            this.bulkMessageDraft = '';
            this.bulkMessageError = '';
        },

        async submitBulkMessage() {
            if (this.bulkEditingIndex !== null) {
                await this.updateBulkMessage();
            } else {
                await this.sendBulkMessage();
            }
        },

        async sendBulkMessage() {
            const parent = this.parentModal;
            const ids = Array.isArray(parent?.bulkIds) ? parent.bulkIds : [];
            const commentaire = (this.bulkMessageDraft || '').trim();

            if (!this.canBulkMessageSelection() || !this.bulkMessageUrl || this.bulkMessageSending || ids.length === 0 || commentaire === '') {
                return;
            }

            this.bulkMessageSending = true;
            this.bulkMessageError = '';

            try {
                const response = await window.GappUI.HttpClient.post(this.bulkMessageUrl, {
                    realisationTache_ids: ids,
                    commentaire,
                    set_revision_necessaire: Boolean(this.bulkMessageSetRevision),
                });

                this.bulkMessageDraft = '';
                const sentTasks = Number(response?.sent_tasks_count ?? ids.length);
                const sentLearners = Number(response?.recipients_count ?? this.bulkRecipients.length);
                const revCount = Number(response?.revision_applied_count ?? 0);
                const summary = revCount > 0
                    ? `${sentTasks} tâche(s) · ${sentLearners} apprenant(s) · ${revCount} en révision`
                    : `${sentTasks} tâche(s) · ${sentLearners} apprenant(s)`;

                this.bulkSentMessages.push({
                    message_ids: Array.isArray(response?.message_ids) ? response.message_ids : [],
                    commentaire,
                    summary,
                    time_label: response?.data?.time_label || '',
                    is_edited: false,
                    deleting: false,
                });

                window.GappUI?.Notifier?.success(response?.message || '{{ __("Message envoyé aux apprenants sélectionnés.") }}');

                if (revCount > 0) {
                    window.dispatchEvent(new CustomEvent('gapp:saved', {
                        detail: {
                            entity: parent.entity,
                            channel: parent.channel,
                            item: null,
                            mode: 'bulk',
                        },
                    }));
                }
            } catch (error) {
                this.bulkMessageError = error?.isValidation
                    ? (Object.values(error.errors || {}).flat()[0] || error.message || 'Erreur de validation.')
                    : (error?.message || '{{ __("Erreur lors de l’envoi du message.") }}');
                window.GappUI?.Notifier?.error(this.bulkMessageError);
            } finally {
                this.bulkMessageSending = false;
            }
        },

        async updateBulkMessage() {
            const idx = this.bulkEditingIndex;
            const target = idx !== null ? this.bulkSentMessages[idx] : null;
            const commentaire = (this.bulkMessageDraft || '').trim();

            if (!target || !Array.isArray(target.message_ids) || target.message_ids.length === 0 || !this.bulkMessageUpdateUrl || this.bulkMessageSending || commentaire === '') {
                return;
            }

            this.bulkMessageSending = true;
            this.bulkMessageError = '';

            try {
                const response = await window.GappUI.HttpClient.patch(this.bulkMessageUpdateUrl, {
                    message_ids: target.message_ids,
                    commentaire,
                });

                target.commentaire = response?.commentaire || commentaire;
                target.is_edited = true;
                if (response?.time_label) {
                    target.time_label = response.time_label;
                }
                this.bulkEditingIndex = null;
                this.bulkMessageDraft = '';

                window.GappUI?.Notifier?.success(response?.message || '{{ __("Message modifié sur toutes les tâches.") }}');
            } catch (error) {
                this.bulkMessageError = error?.isValidation
                    ? (Object.values(error.errors || {}).flat()[0] || error.message || 'Erreur de validation.')
                    : (error?.message || '{{ __("Erreur lors de la modification du message.") }}');
                window.GappUI?.Notifier?.error(this.bulkMessageError);
            } finally {
                this.bulkMessageSending = false;
            }
        },

        async deleteBulkMessage(idx) {
            const target = this.bulkSentMessages[idx];
            if (!target || !Array.isArray(target.message_ids) || target.message_ids.length === 0 || !this.bulkMessageDestroyUrl || target.deleting) {
                return;
            }

            const confirmed = window.GappUI?.Notifier?.confirmDelete
                ? await window.GappUI.Notifier.confirmDelete({
                    title: '{{ __("Supprimer ce message en masse ?") }}',
                    text: '{{ __("Ce message sera supprimé du fil de discussion de toutes les tâches concernées.") }}',
                })
                : window.confirm('{{ __("Supprimer ce message sur toutes les tâches concernées ?") }}');

            if (!confirmed) {
                return;
            }

            target.deleting = true;
            this.bulkMessageError = '';

            try {
                const response = await window.GappUI.HttpClient.delete(this.bulkMessageDestroyUrl, {
                    message_ids: target.message_ids,
                });

                if (this.bulkEditingIndex === idx) {
                    this.cancelEditBulkMessage();
                } else if (this.bulkEditingIndex !== null && this.bulkEditingIndex > idx) {
                    this.bulkEditingIndex--;
                }
                this.bulkSentMessages.splice(idx, 1);

                window.GappUI?.Notifier?.success(response?.message || '{{ __("Message supprimé sur toutes les tâches.") }}');
            } catch (error) {
                target.deleting = false;
                this.bulkMessageError = error?.message || '{{ __("Erreur lors de la suppression du message.") }}';
                window.GappUI?.Notifier?.error(this.bulkMessageError);
            }
        },

        resolveBulkFormateurIds(ids = [], items = []) {
            const found = new Set();
            const byId = new Map();
            (Array.isArray(items) ? items : []).forEach((it) => {
                if (it && it.id !== undefined && it.id !== null) {
                    byId.set(String(it.id), it);
                }
            });
            const sourceIds = (Array.isArray(ids) && ids.length > 0)
                ? ids.map(String)
                : Array.from(byId.keys());

            sourceIds.forEach((idKey) => {
                const item = byId.get(idKey) || this.itemsCache[idKey] || null;
                const tacheId = item?.tache_id ? String(item.tache_id) : '';
                const fId = item?.formateur_id ?? this.tachesMeta[tacheId]?.formateur_id ?? null;
                if (fId) {
                    found.add(String(fId));
                }
            });

            return Array.from(found);
        },

        resolveTargetFormateurIdForBulk(formTacheId) {
            const tacheFormateurId = formTacheId ? (this.tachesMeta[String(formTacheId)]?.formateur_id ?? null) : null;
            if (this.bulkFormateurIds.length === 1) {
                return this.bulkFormateurIds[0];
            }
            if (this.bulkFormateurIds.length > 1) {
                if (this.activeFormateurId && this.bulkFormateurIds.includes(this.activeFormateurId)) {
                    return this.activeFormateurId;
                }
                return this.bulkFormateurIds[0];
            }
            if (tacheFormateurId) {
                return String(tacheFormateurId);
            }
            if (this.activeFormateurId) {
                return this.activeFormateurId;
            }
            return null;
        },

        syncState(isOpen, mode, entityId, formTacheId, formEtatId, formNote, formIsLiveCoding, formIsRattrapage, formRemarqueEvaluateur) {
            void this.bulkSelectionVersion;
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

            if (mode === 'bulk') {
                const parent = this.parentModal;
                const bulkIds = Array.isArray(parent?.bulkIds) ? parent.bulkIds : [];
                if (this.bulkFormateurIds.length === 0 && bulkIds.length > 0) {
                    const resolvedFromCache = this.resolveBulkFormateurIds(bulkIds, []);
                    if (resolvedFromCache.length > 0) {
                        this.bulkFormateurIds = resolvedFromCache;
                        this.bulkHasMultipleFormateurs = resolvedFromCache.length > 1;
                    } else if (this.showUrl) {
                        const firstId = String(bulkIds[0]);
                        if (!this._fetchingIds[firstId]) {
                            this._fetchingIds[firstId] = true;
                            window.GappUI.HttpClient.get(this.showUrl.replace(':id', firstId))
                                .then((payload) => {
                                    const loaded = payload?.item || payload;
                                    if (loaded && loaded.id) {
                                        this.itemsCache[String(loaded.id)] = loaded;
                                        this.cacheVersion++;
                                        this.bulkFormateurIds = this.resolveBulkFormateurIds(bulkIds, [loaded]);
                                        this.bulkHasMultipleFormateurs = this.bulkFormateurIds.length > 1;
                                        this._lastFilterSig = '';
                                        this.bulkSelectionVersion++;
                                    }
                                })
                                .catch(() => {})
                                .finally(() => {
                                    delete this._fetchingIds[firstId];
                                });
                        }
                    }
                }

                const targetFormateurId = this.resolveTargetFormateurIdForBulk(formTacheId);
                if (targetFormateurId) {
                    this.applyFormateurEtats(etatSelect, targetFormateurId, String(formEtatId || ''), 'bulk');
                    return;
                }

                const restoreSig = 'bulk::all';
                if (this._lastFilterSig !== restoreSig) {
                    this._lastFilterSig = restoreSig;
                    clearTimeout(this._optionsTimer);
                    this._optionsTimer = setTimeout(() => {
                        window.GappUI.Select2Adapter.restoreInitialOptions(etatSelect, String(formEtatId || ''));
                    }, 30);
                }
                return;
            }

            if (mode !== 'edit') {
                const createTacheFormateurId = formTacheId ? (this.tachesMeta[String(formTacheId)]?.formateur_id ?? null) : null;
                const createFormateurId = createTacheFormateurId ? String(createTacheFormateurId) : this.activeFormateurId;
                if (createFormateurId && Array.isArray(this.etatsByFormateur[createFormateurId])) {
                    this.applyFormateurEtats(etatSelect, createFormateurId, String(formEtatId || ''), 'create');
                    return;
                }
                const restoreSig = `${mode}::all`;
                if (this._lastFilterSig !== restoreSig) {
                    this._lastFilterSig = restoreSig;
                    clearTimeout(this._optionsTimer);
                    this._optionsTimer = setTimeout(() => {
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
                            this.applyFormateurEtats(etatSelect, loaded.formateur_id, String(loaded.etat_realisation_tache_id || formEtatId || ''), 'edit');
                            this.armAutoSave(180);
                        }
                    })
                    .catch(() => {})
                    .finally(() => {
                        delete this._fetchingIds[String(entityId)];
                    });
                return;
            }

            this.applyFormateurEtats(etatSelect, formateurId, String(formEtatId || ''), 'edit');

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

        applyFormateurEtats(etatSelect, formateurId, selectedEtatId, modeKey = 'edit') {
            if (!etatSelect || !window.GappUI?.Select2Adapter) return;
            const fKey = formateurId ? String(formateurId) : '';
            const options = fKey && Array.isArray(this.etatsByFormateur[fKey])
                ? this.etatsByFormateur[fKey]
                : null;

            if (!options) return;

            const sig = `${modeKey}::${this._currentEntityId || ''}::${fKey}`;
            if (this._lastFilterSig === sig) return;
            this._lastFilterSig = sig;

            clearTimeout(this._optionsTimer);
            this._optionsTimer = setTimeout(() => {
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
        },

        isPrototypeEvaluation() {
            const cached = this.currentCachedItem();
            if (cached?.is_prototype_evaluation !== undefined) {
                return Boolean(cached.is_prototype_evaluation);
            }
            const meta = this.currentMeta();
            return meta?.phase_code === 'N2' || Boolean(meta?.is_live_coding_task);
        },

        isProjetEvaluation() {
            const cached = this.currentCachedItem();
            if (cached?.is_projet_evaluation !== undefined) {
                return Boolean(cached.is_projet_evaluation);
            }
            const meta = this.currentMeta();
            return meta?.phase_code === 'N3';
        },

        hasUaEvaluation() {
            const cached = this.currentCachedItem();
            if (cached?.has_ua_evaluation !== undefined) {
                return Boolean(cached.has_ua_evaluation);
            }
            return this.isPrototypeEvaluation() || this.isProjetEvaluation();
        }
    };
};

window.isRealisationTacheUaTabVisible = function (tachesMeta, tacheId, tabType) {
    const key = tacheId !== undefined && tacheId !== null ? String(tacheId) : '';
    const meta = (key && tachesMeta && typeof tachesMeta === 'object') ? (tachesMeta[key] || null) : null;
    if (!meta) return true;
    const isPrototype = meta.phase_code === 'N2' || Boolean(meta.is_live_coding_task);
    const isProjet = meta.phase_code === 'N3';
    if (tabType === 'prototype') return isPrototype;
    if (tabType === 'projet') return isProjet;
    return true;
};

</script>
@endonce
@endsection
