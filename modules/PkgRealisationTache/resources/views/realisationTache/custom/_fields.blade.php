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
    background-color: var(--aui-status-success-text);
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
             x-effect="syncState(isOpen, mode, entityId, form.tache_id, form.etat_realisation_tache_id, form.note, form.is_live_coding, form.remarque_evaluateur)">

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

                    {{-- Colonne droite : Chat pédagogique (mode Édition uniquement, hors <form>) --}}
                    <div class="lg:col-span-5" x-show="mode === 'edit'" x-cloak>
                        <div class="flex h-full min-h-[460px] max-h-[68vh] flex-col overflow-hidden rounded-xl border"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface);"
                             x-data="realisationTacheChat(@js($chatUrls), @js($chatOptions))"
                             x-effect="syncTarget(isOpen && mode === 'edit' ? entityId : null)">
                            <div class="flex items-center justify-between border-b px-3.5 py-2.5"
                                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                <span class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                                    <i class="fas fa-comments" style="color: var(--aui-status-success-text);"></i>
                                    <span>{{ __('Échanges sur la tâche') }}</span>
                                </span>
                                <span class="aui-badge aui-badge-neutral aui-tabular" x-text="messages.length"></span>
                            </div>

                            <template x-if="pinnedFeedback">
                                <div class="flex items-start gap-2 border-b px-3.5 py-2 text-xs"
                                     style="border-color: var(--aui-status-warning-border); background-color: var(--aui-status-warning-bg);">
                                    <i class="fas fa-thumbtack mt-0.5 shrink-0" style="color: var(--aui-status-warning-text);"></i>
                                    <div class="min-w-0">
                                        <span class="block text-[11px] font-semibold" style="color: var(--aui-status-warning-text);">{{ __('Feedback principal formateur') }}</span>
                                        <span class="break-words" style="color: var(--aui-text);" x-text="pinnedFeedback"></span>
                                    </div>
                                </div>
                            </template>

                            <div class="flex-1 overflow-y-auto p-3 space-y-2"
                                 x-ref="messagesContainer"
                                 style="background-color: var(--aui-surface-subtle); min-height: 280px;">
                                <template x-if="loading">
                                    <div class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                                        <i class="fas fa-spinner fa-spin mr-1"></i>{{ __('Chargement des messages...') }}
                                    </div>
                                </template>

                                <template x-if="!loading && errorMessage">
                                    <div class="rounded-lg border px-3 py-2 text-xs"
                                         style="background-color: var(--aui-status-warning-bg); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);"
                                         x-text="errorMessage"></div>
                                </template>

                                <template x-if="!loading && !errorMessage && messages.length === 0">
                                    <div class="py-10 text-center text-xs" style="color: var(--aui-text-muted);">
                                        <i class="far fa-comments mb-2 block text-lg opacity-60"></i>
                                        <span>{{ __('Aucun message pour le moment.') }}</span>
                                    </div>
                                </template>

                                <template x-for="(msg, index) in messages" :key="msg.id">
                                    <div>
                                        {{-- Séparateur de date --}}
                                        <template x-if="index === 0 || messages[index - 1].date_label !== msg.date_label">
                                            <div class="my-2 text-center">
                                                <span class="aui-badge aui-badge-neutral text-[11px]" x-text="msg.date_label"></span>
                                            </div>
                                        </template>

                                        {{-- Bulle message --}}
                                        <div class="mb-2 flex" :class="msg.is_mine ? 'justify-end' : 'justify-start'">
                                            <div class="max-w-[85%] rounded-xl border px-3 py-2 text-xs shadow-xs"
                                                 :style="msg.is_mine
                                                     ? { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-border-strong)' }
                                                     : { backgroundColor: 'var(--aui-surface)', borderColor: 'var(--aui-border)' }">
                                                <div class="mb-1 flex items-center justify-between gap-2">
                                                    <span class="font-semibold"
                                                          :style="{ color: msg.sender_role === 'formateur' ? 'var(--aui-brand)' : 'var(--aui-status-success-text)' }"
                                                          x-text="msg.sender_name"></span>
                                                    <div class="inline-flex items-center gap-1" x-show="msg.can_pin_feedback || msg.can_edit || msg.can_delete">
                                                        <template x-if="msg.can_pin_feedback">
                                                            <button type="button"
                                                                    class="rounded p-0.5 transition-opacity hover:opacity-80"
                                                                    :style="{ color: msg.is_pinned_feedback ? 'var(--aui-status-warning-text)' : 'var(--aui-text-muted)' }"
                                                                    @click="pinFeedback(msg)"
                                                                    :title="msg.is_pinned_feedback ? '{{ __('Retirer du feedback principal') }}' : '{{ __('Fixer comme feedback principal') }}'">
                                                                <i class="fas fa-thumbtack text-[10px]"></i>
                                                            </button>
                                                        </template>
                                                        <template x-if="msg.can_edit">
                                                            <button type="button"
                                                                    class="rounded p-0.5 transition-opacity hover:opacity-80"
                                                                    style="color: var(--aui-text-muted);"
                                                                    @click="startEdit(msg)"
                                                                    title="{{ __('Modifier') }}">
                                                                <i class="fas fa-pen text-[10px]"></i>
                                                            </button>
                                                        </template>
                                                        <template x-if="msg.can_delete">
                                                            <button type="button"
                                                                    class="rounded p-0.5 transition-opacity hover:opacity-80"
                                                                    style="color: var(--aui-status-danger-text);"
                                                                    @click="deleteMessage(msg)"
                                                                    title="{{ __('Supprimer') }}">
                                                                <i class="fas fa-trash text-[10px]"></i>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>

                                                <template x-if="msg.is_pinned_feedback">
                                                    <div class="mb-1">
                                                        <span class="aui-badge aui-badge-warning text-[10px]">
                                                            <i class="fas fa-thumbtack mr-1"></i>{{ __('Feedback principal') }}
                                                        </span>
                                                    </div>
                                                </template>

                                                <div class="whitespace-pre-wrap break-words text-[13px] leading-snug"
                                                     style="color: var(--aui-text);"
                                                     x-text="msg.commentaire"></div>

                                                <div class="mt-1 text-right text-[10px]" style="color: var(--aui-text-muted);">
                                                    <span x-text="msg.time_label"></span>
                                                    <template x-if="msg.is_edited">
                                                        <span class="ml-1 italic">{{ __('(modifié)') }}</span>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="!loading && !errorMessage && typingUsers.length > 0">
                                    <div class="mb-2 flex justify-start">
                                        <div class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs italic"
                                             style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-muted);">
                                            <span class="gapp-typing-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                                            <span x-text="typingLabel()"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="border-t p-2.5" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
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

                                <template x-if="editingId !== null">
                                    <div class="mb-2 flex items-center justify-between rounded-lg border px-2.5 py-1 text-xs"
                                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                        <span class="font-medium" style="color: var(--aui-brand);">
                                            <i class="fas fa-pen mr-1"></i>{{ __('Modification du message') }}
                                        </span>
                                        <button type="button"
                                                class="aui-btn aui-btn-ghost aui-btn-xs"
                                                @click="cancelEdit()">
                                            {{ __('Annuler') }} (Échap)
                                        </button>
                                    </div>
                                </template>

                                <div class="flex items-end gap-2">
                                    <textarea
                                        x-ref="chatInput"
                                        x-model="draft"
                                        rows="2"
                                        class="aui-textarea flex-1 resize-none text-xs"
                                        placeholder="{{ __('Écrire un message... (Entrée pour envoyer)') }}"
                                        :disabled="sending"
                                        @input="onDraftInput()"
                                        @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); sendMessage(); }"
                                        @keydown.escape="if (editingId !== null) { $event.preventDefault(); $event.stopPropagation(); cancelEdit(); }"
                                    ></textarea>
                                    <button type="button"
                                            class="aui-btn aui-btn-success aui-btn-sm shrink-0"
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

window.realisationTacheChat = function (urls, options = {}) {
    return {
        urls: urls || {},
        canManageRevision: Boolean(options?.canManageRevision),
        chatAutoRevision: Boolean(options?.initialAutoRevision),
        canProposeRevision: false,
        savingRevisionPref: false,
        applyingRevision: false,
        showRevisionProposal: false,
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
            this.showRevisionProposal = false;
            this.canProposeRevision = false;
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

                if (res?.can_manage_chat_revision !== undefined) {
                    this.canManageRevision = Boolean(res.can_manage_chat_revision);
                }
                if (!silent && res?.chat_auto_revision !== undefined) {
                    this.chatAutoRevision = Boolean(res.chat_auto_revision);
                }
                if (res?.can_propose_revision !== undefined) {
                    this.canProposeRevision = Boolean(res.can_propose_revision);
                    if (!this.canProposeRevision) {
                        this.showRevisionProposal = false;
                    }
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
                    const payload = { commentaire: text };
                    if (this.canManageRevision) {
                        payload.set_revision_necessaire = Boolean(this.chatAutoRevision);
                    }
                    const res = await window.GappUI.HttpClient.post(url, payload);
                    if (res?.data) {
                        this.messages.push(res.data);
                    }
                    this._lastMessagesSig = JSON.stringify(this.messages);
                    this.draft = '';
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.value = '';
                    }
                    if (res?.can_propose_revision !== undefined) {
                        this.canProposeRevision = Boolean(res.can_propose_revision);
                    }
                    if (res?.revision_applied) {
                        this.showRevisionProposal = false;
                        this.notifyRevisionApplied(res);
                    } else if (this.canManageRevision && this.canProposeRevision && !this.chatAutoRevision) {
                        this.showRevisionProposal = true;
                    }
                    this.scrollToBottom();
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Impossible d’enregistrer le message.');
            } finally {
                this.sending = false;
            }
        },

        async toggleChatAutoRevision(enabled) {
            if (!this.canManageRevision || !this.urls.revisionPreference || this.savingRevisionPref) {
                return;
            }
            const prev = this.chatAutoRevision;
            this.chatAutoRevision = Boolean(enabled);
            this.savingRevisionPref = true;
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.revisionPreference, {
                    enabled: this.chatAutoRevision,
                });
                if (res?.enabled !== undefined) {
                    this.chatAutoRevision = Boolean(res.enabled);
                }
                if (this.chatAutoRevision) {
                    this.showRevisionProposal = false;
                }
                window.GappUI?.Notifier?.success(
                    res?.message || (this.chatAutoRevision
                        ? '{{ __("Révision automatique activée dans le chat.") }}'
                        : '{{ __("Révision automatique désactivée dans le chat.") }}')
                );
            } catch (error) {
                this.chatAutoRevision = prev;
                window.GappUI?.Notifier?.error(error?.message || 'Impossible d’enregistrer le paramètre.');
            } finally {
                this.savingRevisionPref = false;
            }
        },

        async applyRevisionFromProposal() {
            if (!this.canManageRevision || !this.activeTaskId || !this.urls.passerEnRevision || this.applyingRevision) {
                return;
            }
            this.applyingRevision = true;
            try {
                const url = this.urls.passerEnRevision.replace(':id', String(this.activeTaskId));
                const res = await window.GappUI.HttpClient.post(url, {});
                this.showRevisionProposal = false;
                if (res?.can_propose_revision !== undefined) {
                    this.canProposeRevision = Boolean(res.can_propose_revision);
                }
                if (res?.changed) {
                    this.notifyRevisionApplied(res);
                } else {
                    window.GappUI?.Notifier?.info(res?.message || '{{ __("La tâche n’a pas été modifiée.") }}');
                }
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Impossible de passer en révision nécessaire.');
            } finally {
                this.applyingRevision = false;
            }
        },

        notifyRevisionApplied(res) {
            window.GappUI?.Notifier?.success(
                res?.message || '{{ __("Tâche passée en « Révision nécessaire ».") }}'
            );
            window.dispatchEvent(new CustomEvent('realisation-tache:chat-revision-applied', {
                detail: {
                    id: res?.item?.id || this.activeTaskId,
                    item: res?.item || null,
                    etat_realisation_tache_id: res?.etat_realisation_tache_id || null,
                    workflow_code: res?.workflow_code || 'REVISION_NECESSAIRE',
                },
            }));
            window.dispatchEvent(new CustomEvent('gapp:saved', {
                detail: {
                    entity: 'realisationTache',
                    item: res?.item || null,
                    mode: 'edit',
                },
            }));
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
