@extends('layouts.admin-tw')

@section('title', __('Console de Pilotage'))

@section('content')
@php
    $consoleConfig = [
        'initialSnapshot' => $snapshot,
        'filterOptions' => $filterOptions,
        'initialFilters' => $initialFilters,
        'urls' => [
            'data' => route('consolePilotage.data'),
            'checkUpdates' => route('consolePilotage.checkUpdates'),
            'refreshStats' => route('consolePilotage.refreshStats'),
            'filterOptions' => \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.filterContextOptions')
                ? route('widgetUtilisateurs.filterContextOptions')
                : null,
        ],
    ];
@endphp

<script type="application/json" id="console-pilotage-config">@json($consoleConfig)</script>

<div id="console-pilotage-root"
     class="flex flex-col gap-3"
     x-data="consolePilotageApp(JSON.parse(document.getElementById('console-pilotage-config').textContent))"
     @gapp:console-mutated.window="fetchSnapshot()"
     @gapp:saved.window="fetchSnapshot()">

    {{-- ZONE 1 : Barre de Contexte, Urgences & Fraîcheur (zéro ruban intermédiaire) --}}
    <div class="aui-card flex flex-wrap items-center justify-between gap-2.5 px-3.5 py-2.5">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs"
                  style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);">
                <i class="fas fa-sliders-h"></i>
            </span>
            <h1 class="text-sm font-semibold" style="color: var(--aui-text);">{{ __('Console de Pilotage') }}</h1>

            <select class="aui-input aui-input-sm w-40" x-model="filters.filiere_id" @change="onContextFilterChange('filiere')">
                <option value="">{{ __('Toutes filières') }}</option>
                <template x-for="f in (filterOptions.filieres || [])" :key="'f-' + f.id">
                    <option :value="String(f.id)" x-text="f.label || f.nom"></option>
                </template>
            </select>

            <select class="aui-input aui-input-sm w-40" x-model="filters.groupe_id" @change="onContextFilterChange('groupe')">
                <option value="">{{ __('Tous groupes') }}</option>
                <template x-for="g in (filterOptions.groupes || [])" :key="'g-' + g.id">
                    <option :value="String(g.id)" x-text="g.label || g.code || g.nom"></option>
                </template>
            </select>

            <select class="aui-input aui-input-sm w-48" x-model="filters.projet_id" @change="fetchSnapshot()">
                <option value="">{{ __('Tous projets') }}</option>
                <template x-for="p in (filterOptions.projets || [])" :key="'p-' + p.id">
                    <option :value="String(p.id)" x-text="p.label || p.titre"></option>
                </template>
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    class="aui-btn aui-btn-sm"
                    :class="urgencyOnly ? 'aui-btn-danger-soft font-semibold' : 'aui-btn-secondary'"
                    @click="urgencyOnly = !urgencyOnly">
                <i class="fas fa-bolt"></i>
                <span>{{ __('Urgences') }}</span>
            </button>

            <span class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[11px] aui-tabular"
                  style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                <i class="far fa-clock text-[10px]" style="color: var(--aui-brand);"></i>
                <strong x-text="snapshot.updated_time || '--:--'"></strong>
            </span>

            <button type="button"
                    x-show="isStale"
                    x-cloak
                    :disabled="loading"
                    @click="forceRefresh()"
                    class="aui-btn aui-btn-sm font-semibold"
                    style="background-color: var(--aui-status-amber-soft); border-color: var(--aui-status-amber-border); color: var(--aui-status-amber-text);">
                <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }"></i>
                <span>{{ __('Mettre à jour') }}</span>
            </button>
        </div>
    </div>

    {{-- CORPS 2 COLONNES : ZONE 2 (Poste Central 70%) + ZONE 3 (Accompagnement & Absences 30%) --}}
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-12">
        {{-- ZONE 2 : Poste Central (Onglets enrichis, zéro carte KPI) --}}
        <section class="aui-card flex flex-col overflow-hidden lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3 py-2"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="flex flex-wrap items-center gap-1.5" role="tablist">
                    <button type="button"
                            class="aui-btn aui-btn-sm"
                            :class="activeTab === 'activite' ? 'aui-btn-primary' : 'aui-btn-ghost'"
                            @click="activeTab = 'activite'">
                        <span>{{ __('Activité Séance') }}</span>
                        <span class="aui-badge aui-badge-neutral aui-tabular"
                              x-text="(snapshot.badges?.activite?.en_travail_count ?? 0) + '/' + (snapshot.badges?.activite?.total_non_absents ?? 0)"></span>
                        <template x-if="(snapshot.badges?.activite?.hors_cadre_count ?? 0) > 0">
                            <span class="aui-badge aui-badge-warning aui-tabular"
                                  x-text="(snapshot.badges.activite.hors_cadre_count) + ' hors cadre'"></span>
                        </template>
                    </button>

                    <button type="button"
                            class="aui-btn aui-btn-sm"
                            :class="activeTab === 'encadrement' ? 'aui-btn-primary' : 'aui-btn-ghost'"
                            @click="activeTab = 'encadrement'">
                        <span>{{ __('Encadrement & Live Coding') }}</span>
                        <span class="aui-badge aui-badge-info aui-tabular"
                              x-text="encadrementTabLabel()"></span>
                    </button>

                    <button type="button"
                            class="aui-btn aui-btn-sm"
                            :class="activeTab === 'validation' ? 'aui-btn-primary' : 'aui-btn-ghost'"
                            @click="activeTab = 'validation'">
                        <span>{{ __('File de validation') }}</span>
                        <span class="aui-badge aui-badge-info aui-tabular"
                              x-text="snapshot.badges?.validation?.total ?? 0"></span>
                        <template x-if="(snapshot.badges?.validation?.over_48h_count ?? 0) > 0">
                            <span class="aui-badge aui-badge-danger aui-tabular"
                                  x-text="'! ' + snapshot.badges.validation.over_48h_count + ' >48h'"></span>
                        </template>
                    </button>
                </div>

                <input type="search"
                       x-model="search"
                       class="aui-input aui-input-sm w-44"
                       placeholder="{{ __('Filtrer apprenant / tâche...') }}">
            </div>

            <div class="max-h-[72vh] overflow-y-auto p-3">
                {{-- ONGLET 1 : ACTIVITÉ SÉANCE --}}
                <div x-show="activeTab === 'activite'" class="space-y-2">
                    <template x-if="filteredActivite().length === 0">
                        <p class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant sur ce filtre.') }}</p>
                    </template>
                    <table class="aui-table text-xs" x-show="filteredActivite().length > 0">
                        <thead>
                            <tr>
                                <th>{{ __('Apprenant & Parcours') }}</th>
                                <th>{{ __('Statut') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in filteredActivite()" :key="'act-' + row.id">
                                <tr class="cursor-pointer" @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                    <td>
                                        <div class="flex items-center gap-1.5 font-semibold">
                                            <span x-text="row.apprenant_nom"></span>
                                            <span class="aui-badge aui-badge-info" x-text="'Parcours-' + (row.parcours_code || 'N1')"></span>
                                        </div>
                                        <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre || '—'"></div>
                                    </td>
                                    <td>
                                        <span class="aui-badge"
                                              :class="toneBadgeClass(row.tone)"
                                              x-text="row.statut_code"></span>
                                    </td>
                                    <td class="text-right" @click.stop>
                                        <div class="inline-flex items-center gap-1">
                                            <template x-if="row.actions?.autoriser_parallele_url">
                                                <button type="button"
                                                        class="aui-btn aui-btn-warning-soft aui-btn-xs"
                                                        @click="postAction(row.actions.autoriser_parallele_url)">
                                                    <i class="fas fa-check"></i>{{ __('Autoriser parallèle') }}
                                                </button>
                                            </template>
                                            <template x-if="row.actions?.taches_modal_url">
                                                <button type="button"
                                                        class="aui-btn aui-btn-secondary aui-btn-xs"
                                                        @click="openAppModal(row.apprenant_nom + ' — Tâches', row.actions.taches_modal_url, row.actions.taches_full_url)">
                                                    <i class="fas fa-list"></i>{{ __('Tâches') }}
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- ONGLET 2 : ENCADREMENT & LIVE CODING --}}
                <div x-show="activeTab === 'encadrement'" x-cloak class="space-y-3">
                    <template x-for="lc in (snapshot.encadrement?.banners || [])" :key="'lc-' + (lc.tache_affectation_id || lc.tache_id)">
                        <div class="space-y-2 rounded-lg border p-3 text-xs"
                             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                    <span class="aui-badge aui-badge-info" x-text="'Parcours-' + lc.parcours_code"></span>
                                    <span x-text="lc.tache_titre"></span>
                                    <template x-if="lc.consult_class_modal_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-ghost aui-btn-xs"
                                                @click="openAppModal(lc.tache_titre + ' — Classe', lc.consult_class_modal_url, lc.consult_class_modal_url)">
                                            <i class="fas fa-users"></i>{{ __('Classe') }}
                                        </button>
                                    </template>
                                </div>
                                <span class="aui-badge aui-tabular"
                                      :class="lc.seuil_atteint ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="lc.progression + '% / ' + lc.seuil + '% (' + lc.realisees_count + '/' + lc.actives_count + ')'"></span>
                            </div>

                            <div class="aui-progress">
                                <div class="aui-progress-bar" :style="{ width: Math.min(100, lc.progression) + '%' }"></div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <template x-if="lc.is_running">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium">
                                            <i class="fas fa-video mr-1"></i>
                                            <span x-text="'Live Coding actif — Présentateur : ' + (lc.selected_apprenant_nom || 'Apprenant')"></span>
                                        </span>
                                        <template x-if="lc.valider_lc_url">
                                            <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs" @click="postAction(lc.valider_lc_url)">
                                                <i class="fas fa-check-double"></i>{{ __('Valider Live Coding') }}
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="!lc.is_running">
                                    <div class="flex w-full flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5" x-data="{ seuilVal: lc.seuil, hhmm: lc.date_live_coding_planifiee_hhmm || '' }">
                                            <template x-if="lc.seuil_update_url">
                                                <div class="inline-flex items-center gap-1">
                                                    <input type="number" min="0" max="100" x-model.number="seuilVal" class="aui-input aui-input-sm w-16 text-center aui-tabular">
                                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="postAction(lc.seuil_update_url, { seuil_live_coding: seuilVal })">%</button>
                                                    <template x-if="!lc.seuil_atteint && lc.progression_seuil_cible > 0">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                                @click="postAction(lc.seuil_update_url, { seuil_live_coding: lc.progression_seuil_cible })">
                                                            <i class="fas fa-bolt"></i>
                                                            <span x-text="'Lancer à ' + lc.progression_seuil_cible + '%'"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="lc.live_coding_action_url">
                                                <div class="inline-flex items-center gap-1">
                                                    <input type="time" x-model="hhmm" class="aui-input aui-input-sm w-24 aui-tabular">
                                                    <button type="button"
                                                            class="aui-btn aui-btn-secondary aui-btn-xs"
                                                            :disabled="!hhmm"
                                                            @click="postAction(lc.live_coding_action_url, { heure_minute: hhmm })">
                                                        <i class="fas fa-calendar-check"></i>{{ __('Planifier') }}
                                                    </button>
                                                </div>
                                            </template>
                                        </div>

                                        <template x-if="lc.live_coding_action_url">
                                            <button type="button"
                                                    class="aui-btn aui-btn-primary aui-btn-xs"
                                                    @click="postAction(lc.live_coding_action_url, { lancer_maintenant: true })">
                                                <i class="fas fa-play"></i>{{ __('Lancer Live Coding') }}
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <table class="aui-table text-xs" x-show="filteredEncadrement().length > 0">
                        <thead>
                            <tr>
                                <th>{{ __('Apprenant & Situation') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in filteredEncadrement()" :key="'enc-' + row.id">
                                <tr class="cursor-pointer" @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                    <td>
                                        <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                                            <span x-text="row.apprenant_nom"></span>
                                            <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.etat_nom"></span>
                                        </div>
                                        <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
                                    </td>
                                    <td class="text-right" @click.stop>
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                            <template x-if="row.actions?.choisir_lc_url">
                                                <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs"
                                                        @click="postAction(row.actions.choisir_lc_url, { lancer_maintenant: true, realisation_tache_id: row.realisation_tache_id })">
                                                    <i class="fas fa-video"></i>{{ __('Présenter') }}
                                                </button>
                                            </template>
                                            <template x-if="row.actions?.pause_url">
                                                <button type="button" class="aui-btn aui-btn-warning-soft aui-btn-xs" @click="postAction(row.actions.pause_url)">
                                                    <i class="fas fa-pause"></i>{{ __('Pause') }}
                                                </button>
                                            </template>
                                            <template x-if="row.actions?.valider_lc_url">
                                                <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs" @click="postAction(row.actions.valider_lc_url)">
                                                    <i class="fas fa-check-double"></i>{{ __('Valider Live Coding') }}
                                                </button>
                                            </template>
                                            <template x-if="row.actions?.non_valide_url">
                                                <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-xs" @click="postAction(row.actions.non_valide_url)">
                                                    <i class="fas fa-ban"></i>{{ __('Non valide') }}
                                                </button>
                                            </template>
                                            <template x-if="row.actions?.drawer_url">
                                                <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click="openTaskDrawer(row.actions.drawer_url)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- ONGLET 3 : VALIDATION RAPIDE (INBOX ZERO PAIRS) --}}
                <div x-show="activeTab === 'validation'" x-cloak class="space-y-2">
                    <template x-if="filteredValidation().length === 0">
                        <p class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune tâche en attente de validation.') }}</p>
                    </template>
                    <table class="aui-table text-xs" x-show="filteredValidation().length > 0">
                        <thead>
                            <tr>
                                <th>{{ __('Apprenant & Tâche') }}</th>
                                <th>{{ __('Priorité & Pairs') }}</th>
                                <th class="text-right">{{ __('Action rapide') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in filteredValidation()" :key="'val-' + row.id">
                                <tr class="cursor-pointer" @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                                    <td>
                                        <div class="font-semibold" x-text="row.apprenant_nom"></div>
                                        <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="aui-badge" :class="row.priorite === 1 ? 'aui-badge-brand' : 'aui-badge-info'"
                                                  x-text="row.priorite === 1 ? 'Live Coding · Tuto' : 'Tâche normale'"></span>
                                            <template x-if="row.pairs_eligibles_count > 0">
                                                <span class="aui-badge aui-badge-success aui-tabular" x-text="'Pairs : ' + row.pairs_eligibles_count"></span>
                                            </template>
                                            <template x-if="row.is_over_48h">
                                                <span class="aui-badge aui-badge-danger">&gt; 48h</span>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="text-right" @click.stop>
                                        <div class="inline-flex items-center gap-1">
                                            <template x-if="row.actions?.valider_url">
                                                <button type="button"
                                                        class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                        @click="postAction(row.actions.valider_url, {
                                                            target_code: 'VALIDE_INTERMEDIAIRE',
                                                            avec_pairs: row.pairs_eligibles_count > 0,
                                                            pairs_target_code: 'VALIDE_INTERMEDIAIRE'
                                                        })">
                                                    <i class="fas fa-check"></i>
                                                    <span x-text="row.pairs_eligibles_count > 0 ? ('Val. interm. + Pairs (' + row.pairs_eligibles_count + ')') : 'Val. intermédiaire'"></span>
                                                </button>
                                            </template>
                                            <template x-if="row.actions?.drawer_url">
                                                <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="openTaskDrawer(row.actions.drawer_url)">
                                                    <i class="fas fa-edit"></i>{{ __('Éditer') }}
                                                </button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- ZONE 3 : Colonne Accompagnement (Besoin d'aide T-019) + Assiduité (Absents W-01) --}}
        <aside class="flex flex-col gap-3 lg:col-span-4">
            {{-- Bloc Haut : Besoin d'aide --}}
            <section class="aui-card flex flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b px-3 py-2"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex items-center gap-1.5 text-xs font-semibold">
                        <i class="fas fa-hands-helping" style="color: var(--aui-status-danger);"></i>
                        <span>{{ __("Besoin d'aide") }}</span>
                        <span class="aui-badge aui-badge-danger aui-tabular" x-text="(snapshot.aide?.rows || []).length"></span>
                    </div>
                    <template x-if="snapshot.aide?.historique_modal_url">
                        <button type="button"
                                class="aui-btn aui-btn-ghost aui-btn-xs"
                                @click="openAppModal('Suivi des accompagnements', snapshot.aide.historique_modal_url, snapshot.aide.historique_full_url)">
                            {{ __('Historique') }}
                        </button>
                    </template>
                </div>
                <div class="max-h-72 space-y-2 overflow-y-auto p-2.5">
                    <template x-if="(snapshot.aide?.rows || []).length === 0">
                        <p class="py-4 text-center text-xs" style="color: var(--aui-text-muted);">{{ __("Aucune demande d'aide ouverte.") }}</p>
                    </template>
                    <template x-for="row in (snapshot.aide?.rows || [])" :key="'aide-' + row.id">
                        <div class="cursor-pointer rounded-lg border p-2.5 text-xs"
                             style="border-color: var(--aui-border);"
                             @click="row.actions?.drawer_url && openTaskDrawer(row.actions.drawer_url)">
                            <div class="flex items-center justify-between gap-1 font-semibold">
                                <span x-text="row.apprenant_nom"></span>
                                <span class="aui-badge" :class="toneBadgeClass(row.tone)" x-text="row.source"></span>
                            </div>
                            <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);" x-text="row.tache_titre"></div>
                            <div class="mt-2 flex items-center justify-end gap-1" @click.stop>
                                <template x-if="row.actions?.marquer_traite_url">
                                    <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs" @click="postAction(row.actions.marquer_traite_url)">
                                        <i class="fas fa-check"></i>{{ __('Traité') }}
                                    </button>
                                </template>
                                <template x-if="row.actions?.en_cours_url">
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="postAction(row.actions.en_cours_url)">
                                        <i class="fas fa-play"></i>{{ __('En cours') }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Bloc Bas : Absents du jour (Formateur responsable + Clôture saisie d'absence) --}}
            <section class="aui-card flex flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b px-3 py-2"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex items-center gap-1.5 text-xs font-semibold">
                        <i class="fas fa-user-times" style="color: var(--aui-status-amber);"></i>
                        <span>{{ __('Absents du jour') }}</span>
                    </div>
                    <span class="aui-badge aui-badge-neutral aui-tabular"
                          x-text="(snapshot.badges?.absents?.total_absents ?? 0) + ' abs.'"></span>
                </div>
                <div class="max-h-60 space-y-2 overflow-y-auto p-2.5 text-xs">
                    <template x-if="(snapshot.absents?.rows || []).length === 0">
                        <p class="py-4 text-center" style="color: var(--aui-text-muted);">{{ __('Aucune séance active ou absent aujourd\'hui.') }}</p>
                    </template>
                    <template x-for="row in (snapshot.absents?.rows || [])" :key="'abs-' + row.id">
                        <div class="space-y-1.5 rounded-lg border p-2.5" style="border-color: var(--aui-border);">
                            <div class="flex items-center justify-between gap-1 font-semibold">
                                <span x-text="row.groupe_nom + ' · ' + row.code_seance"></span>
                                <span class="aui-badge aui-tabular"
                                      :class="row.est_cloturee ? 'aui-badge-neutral' : 'aui-badge-warning'"
                                      x-text="row.est_cloturee ? 'Clôturée' : ('Validés ' + row.valides_count + '/' + row.total_apprenants)"></span>
                            </div>
                            <template x-if="(row.absents_labels || []).length > 0">
                                <div class="text-[11px]" style="color: var(--aui-status-danger-text);">
                                    <strong>{{ __('Absents :') }}</strong>
                                    <span x-text="row.absents_labels.join(', ')"></span>
                                </div>
                            </template>
                            <div class="flex flex-wrap items-center justify-end gap-1 pt-1">
                                <template x-if="row.actions?.appel_modal_url">
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs"
                                            @click="openAppModal('Feuille d\'appel — ' + row.code_seance, row.actions.appel_modal_url, row.actions.appel_full_url)">
                                        <i class="fas fa-clipboard-check"></i>{{ __('Appel') }}
                                    </button>
                                </template>
                                <template x-if="row.actions?.valider_confirmes_url">
                                    <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs"
                                            @click="postAction(row.actions.valider_confirmes_url)">
                                        <i class="fas fa-check"></i>{{ __('Valider confirmés') }}
                                    </button>
                                </template>
                                <template x-if="row.actions?.cloturer_url">
                                    <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                            @click="confirmCloseSeance(row)">
                                        <i class="fas fa-lock"></i>{{ __('Clôturer saisie') }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </aside>
    </div>

    {{-- OVERLAY 1 : Tiroir droit d'édition de tâche (<x-ui.drawer>) --}}
    @include('PkgConsolePilotage::consolePilotage._drawer')

    {{-- OVERLAY 2 : Modale applicative embarquée (<x-ui.modal size="xl">) --}}
    @include('PkgConsolePilotage::consolePilotage._app_modal')
</div>

@once
<script>
window.consolePilotageApp = function (cfg) {
    return {
        snapshot: cfg.initialSnapshot || {},
        filterOptions: cfg.filterOptions || {},
        filters: Object.assign({ filiere_id: '', groupe_id: '', projet_id: '' }, cfg.initialFilters || {}),
        urls: cfg.urls || {},
        activeTab: 'activite',
        urgencyOnly: false,
        search: '',
        loading: false,
        isStale: false,
        drawerTask: null,
        drawerForm: { target_code: 'VALIDE_INTERMEDIAIRE', remarque_formateur: '' },
        appModal: { title: '', embedUrl: '', fullUrl: '' },

        init() {
            window.setInterval(() => {
                if (!document.hidden) this.checkFreshness();
            }, 20000);
        },

        toneBadgeClass(tone) {
            return {
                danger: 'aui-badge-danger',
                amber: 'aui-badge-warning',
                brand: 'aui-badge-brand',
                info: 'aui-badge-info',
                success: 'aui-badge-success',
            }[tone] || 'aui-badge-neutral';
        },

        encadrementTabLabel() {
            const s = this.snapshot.badges?.encadrement || {};
            if (s.lc_n1_running) return 'Live Coding N1';
            if (s.lc_n1_ready) return 'Live Coding prêt';
            if (s.tuto_ordre) return 'Tuto #' + s.tuto_ordre;
            return 'Encadrement';
        },

        matchesSearch(values) {
            const q = (this.search || '').trim().toLowerCase();
            if (!q) return true;
            return values.some(v => String(v || '').toLowerCase().includes(q));
        },

        filteredActivite() {
            return (this.snapshot.activite || []).filter(r => {
                if (this.urgencyOnly && !r.is_urgent) return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.parcours_code, r.statut_code]);
            });
        },

        filteredEncadrement() {
            return (this.snapshot.encadrement?.rows || []).filter(r => {
                if (this.urgencyOnly && !r.is_urgent) return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.etat_nom]);
            });
        },

        filteredValidation() {
            return (this.snapshot.validation || []).filter(r => {
                if (this.urgencyOnly && !r.is_urgent) return false;
                return this.matchesSearch([r.apprenant_nom, r.tache_titre, r.projet_titre]);
            });
        },

        async onContextFilterChange(level) {
            if (level === 'filiere') { this.filters.groupe_id = ''; this.filters.projet_id = ''; }
            if (level === 'groupe') { this.filters.projet_id = ''; }
            if (this.urls.filterOptions && window.GappUI?.HttpClient) {
                try {
                    const opts = await window.GappUI.HttpClient.get(this.urls.filterOptions, this.filters);
                    if (opts) this.filterOptions = opts;
                } catch (_) {}
            }
            await this.fetchSnapshot();
        },

        async fetchSnapshot() {
            if (!this.urls.data || !window.GappUI?.HttpClient) return;
            this.loading = true;
            try {
                const res = await window.GappUI.HttpClient.get(this.urls.data, this.filters);
                if (res && !res.unchanged) {
                    this.snapshot = res;
                    this.isStale = false;
                }
            } finally {
                this.loading = false;
            }
        },

        async checkFreshness() {
            if (!this.urls.checkUpdates || !this.snapshot.version || !window.GappUI?.HttpClient) return;
            try {
                const res = await window.GappUI.HttpClient.get(this.urls.checkUpdates, {
                    ...this.filters,
                    _known_version: this.snapshot.version,
                });
                if (res && res.up_to_date === false) this.isStale = true;
            } catch (_) {}
        },

        async forceRefresh() {
            if (!this.urls.refreshStats || !window.GappUI?.HttpClient) return;
            this.loading = true;
            try {
                const res = await window.GappUI.HttpClient.post(this.urls.refreshStats, this.filters);
                if (res?.snapshot) {
                    this.snapshot = res.snapshot;
                    this.isStale = false;
                }
                if (res?.message && window.GappUI?.Notifier) window.GappUI.Notifier.success(res.message);
            } finally {
                this.loading = false;
            }
        },

        async postAction(url, payload = {}) {
            if (!url || !window.GappUI?.HttpClient) return;
            try {
                const res = await window.GappUI.HttpClient.post(url, payload);
                if (res?.message && window.GappUI?.Notifier) window.GappUI.Notifier.success(res.message);
                await this.fetchSnapshot();
            } catch (e) {
                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur lors de l\'action.');
            }
        },

        async confirmCloseSeance(row) {
            if (!window.confirm('Clôturer la saisie d\'absence pour la séance ' + row.code_seance + ' ?')) return;
            await this.postAction(row.actions.cloturer_url);
        },

        async openTaskDrawer(url) {
            if (!url || !window.GappUI?.HttpClient) return;
            try {
                const data = await window.GappUI.HttpClient.get(url);
                this.drawerTask = data;
                this.drawerForm = {
                    target_code: data.etat_code || 'VALIDE_INTERMEDIAIRE',
                    remarque_formateur: data.remarque_formateur || '',
                };
                window.Alpine?.store('activeUi')?.openModal('console-task-drawer', {
                    title: data.apprenant_nom + ' — ' + data.tache_titre,
                    subtitle: data.projet_titre || data.etat_nom,
                });
            } catch (e) {
                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Impossible d\'ouvrir le tiroir.');
            }
        },

        openAppModal(title, embedUrl, fullUrl = '') {
            this.appModal = { title, embedUrl, fullUrl: fullUrl || embedUrl };
            window.Alpine?.store('activeUi')?.openModal('console-app-modal', { title });
        },
    };
};
</script>
@endonce
@endsection
