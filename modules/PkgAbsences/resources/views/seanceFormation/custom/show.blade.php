@extends('layouts.admin-tw')
@section('title', __('PkgAbsences::seanceFormation.singular'))

@section('content')
@php
    $planning = $itemSeanceFormation->seancePlanning;
    $groupe = $planning?->groupe;
    $formateur = $planning?->emploiTemps?->formateur;
    $dateSeanceLabel = $itemSeanceFormation->date_seance
        ? \Carbon\Carbon::parse($itemSeanceFormation->date_seance)->format('d/m/Y')
        : '—';
    $contextKeyShow = 'seanceFormation.show_' . $itemSeanceFormation->id;
    $channelSlugShowPresence = 'presence-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKeyShow), '-');
@endphp

<div id="seanceFormation-crud-show"
     data-seance-formation-id="{{ $itemSeanceFormation->id }}"
     x-data="seanceFormationShowPage({
         seanceId: {{ (int) $itemSeanceFormation->id }},
         counts: @js($statutCounts),
         estCloturee: @js((bool) $itemSeanceFormation->est_cloturee),
         forcerConfirmation: @js((bool) ($itemSeanceFormation->forcer_confirmation_apprenant ?? false)),
         estSeanceEnCours: @js((bool) $estSeanceEnCours),
         presenceChannel: @js($channelSlugShowPresence),
         showJsonUrl: @js(route('seanceFormations.show', ['seanceFormation' => $itemSeanceFormation->id])),
         urls: {
             validerConfirmes: @js(route('seanceFormations.validerConfirmes', ['id' => $itemSeanceFormation->id])),
             marquerPresents: @js(route('seanceFormations.marquerTousPresents', ['id' => $itemSeanceFormation->id])),
             marquerAbsents: @js(route('seanceFormations.marquerTousAbsents', ['id' => $itemSeanceFormation->id])),
             forcerOn: @js(route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 1])),
             forcerOff: @js(route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 0])),
             cloturer: @js(route('seanceFormations.cloturer', ['id' => $itemSeanceFormation->id])),
             reouvrir: @js(route('seanceFormations.reouvrir', ['id' => $itemSeanceFormation->id])),
         }
     })"
     class="space-y-4">

    <x-ui.crud-header
        id="seanceFormation-show-header"
        icon="fas fa-clipboard-check"
        title="{{ __('Feuille d\'appel') }} · {{ $planning?->code_seance ?? '—' }} ({{ $dateSeanceLabel }})"
        :breadcrumbs="[
            ['label' => __('PkgAbsences::PkgAbsences.name'), 'url' => route('seanceFormations.index')],
            ['label' => __('PkgAbsences::seanceFormation.plural'), 'url' => route('seanceFormations.index')],
            ['label' => $planning?->code_seance . ' — ' . $dateSeanceLabel]
        ]"
    />

    <div id="seanceFormation-show-header-card" class="aui-card">
        <div class="p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="aui-badge aui-badge-neutral font-semibold aui-tabular">{{ $planning?->code_seance ?? '—' }}</span>
                    <strong class="text-sm aui-tabular" style="color: var(--aui-text);">{{ $dateSeanceLabel }}</strong>
                    @if($groupe)
                        <span class="aui-badge aui-badge-neutral">
                            <i class="fas fa-users mr-1 opacity-75"></i>{{ $groupe->code ?? $groupe->nom }}
                        </span>
                    @endif
                    @if($formateur)
                        <span class="text-xs" style="color: var(--aui-text-muted);">
                            <i class="fas fa-chalkboard-teacher mr-1"></i>{{ $formateur }}
                        </span>
                    @endif
                    <template x-if="estCloturee">
                        <span class="aui-badge aui-badge-neutral">
                            <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-text-muted);"></span>
                            <span>{{ __('Séance clôturée') }}</span>
                        </span>
                    </template>
                    <template x-if="!estCloturee">
                        <span class="aui-badge aui-badge-neutral">
                            <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-success-text);"></span>
                            <span>{{ __('Séance ouverte') }}</span>
                        </span>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="aui-badge aui-badge-neutral aui-tabular">
                        <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-success-text);"></span>
                        <span>{{ __('Présents :') }} <strong data-sf-stat="PRESENT" x-text="counts.PRESENT ?? 0"></strong></span>
                    </span>
                    <span class="aui-badge aui-badge-neutral aui-tabular">
                        <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-info-text);"></span>
                        <span>{{ __('À vérifier :') }} <strong data-sf-stat="A_VERIFIER" x-text="counts.A_VERIFIER ?? 0"></strong></span>
                    </span>
                    <span class="aui-badge aui-badge-neutral aui-tabular">
                        <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-text-muted);"></span>
                        <span>{{ __('En attente :') }} <strong data-sf-stat="EN_ATTENTE" x-text="counts.EN_ATTENTE ?? 0"></strong></span>
                    </span>
                    <span class="aui-badge aui-badge-neutral aui-tabular">
                        <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-danger-text);"></span>
                        <span>{{ __('Absents :') }} <strong data-sf-stat="ABSENT" x-text="counts.ABSENT ?? 0"></strong></span>
                    </span>
                </div>
            </div>

            <template x-if="!estCloturee && !estSeanceEnCours && !forcerConfirmation">
                <div class="aui-alert aui-alert-warning text-xs">
                    <i class="fas fa-exclamation-triangle mt-0.5 shrink-0"></i>
                    <span>{{ __('Cette séance est déjà passée (hors créneau en cours) : la demande de confirmation apprenant est inactive tant que vous ne la forcez pas.') }}</span>
                </div>
            </template>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3" style="border-color: var(--aui-border);">
                <div class="flex flex-wrap items-center gap-2" x-show="!estCloturee">
                    <button type="button"
                            id="btn-sf-valider-confirmes"
                            class="aui-btn aui-btn-soft aui-btn-sm"
                            :disabled="busy || (counts.A_VERIFIER || 0) === 0"
                            @click="runAction(urls.validerConfirmes)">
                        <i class="fas fa-check-double" style="color: var(--aui-status-info-text);"></i>
                        <span>{{ __('Valider confirmés') }} (<span data-sf-stat="A_VERIFIER" x-text="counts.A_VERIFIER ?? 0"></span>)</span>
                    </button>

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button"
                                id="btn-sf-appel-groupe"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                :disabled="busy || (counts.EN_ATTENTE || 0) === 0"
                                @click="open = !open">
                            <i class="fas fa-users-cog"></i>
                            <span>{{ __('Appel groupé') }} (<span data-sf-stat="EN_ATTENTE" x-text="counts.EN_ATTENTE ?? 0"></span>)</span>
                            <i class="fas fa-chevron-down text-[10px] opacity-70"></i>
                        </button>
                        <div x-show="open"
                             x-cloak
                             class="absolute left-0 z-30 mt-1.5 w-64 overflow-hidden rounded-lg border py-1"
                             style="background-color: var(--aui-surface); border-color: var(--aui-border-strong); box-shadow: var(--aui-shadow-md);">
                            <button type="button"
                                    id="btn-sf-marquer-presents"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                    style="color: var(--aui-text);"
                                    @click="open = false; runAction(urls.marquerPresents, 'Marquer présents tous les apprenants encore « En attente » ?')">
                                <i class="fas fa-user-check" style="color: var(--aui-status-success-text);"></i>
                                <span>{{ __('Marquer les « En attente » Présents') }}</span>
                            </button>
                            <button type="button"
                                    id="btn-sf-marquer-absents"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                    style="color: var(--aui-text);"
                                    @click="open = false; runAction(urls.marquerAbsents, 'Marquer absents tous les apprenants encore « En attente » sans clôturer la séance ?')">
                                <i class="fas fa-user-times" style="color: var(--aui-status-danger-text);"></i>
                                <span>{{ __('Marquer les « En attente » Absents') }}</span>
                            </button>
                        </div>
                    </div>

                    <template x-if="forcerConfirmation">
                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                :disabled="busy"
                                @click="runAction(urls.forcerOff)">
                            <i class="fas fa-ban"></i>
                            <span>{{ __('Désactiver forçage') }}</span>
                        </button>
                    </template>
                    <template x-if="!forcerConfirmation">
                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                :disabled="busy"
                                @click="runAction(urls.forcerOn)">
                            <i class="fas fa-bullhorn"></i>
                            <span>{{ __('Forcer confirmation apprenant') }}</span>
                        </button>
                    </template>
                </div>

                <div class="flex items-center gap-2 ml-auto">
                    <a href="{{ route('seanceFormations.index') }}" class="aui-btn aui-btn-ghost aui-btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>{{ __('Retour') }}</span>
                    </a>
                    <template x-if="!estCloturee">
                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                :disabled="busy"
                                @click="runAction(urls.cloturer, 'Clôturer la séance ? Les apprenants ayant confirmé seront validés présents et les autres marqués absents.')">
                            <i class="fas fa-lock"></i>
                            <span>{{ __('Clôturer la séance') }}</span>
                        </button>
                    </template>
                    <template x-if="estCloturee">
                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                :disabled="busy"
                                @click="runAction(urls.reouvrir, 'Réouvrir cette séance pour permettre la reprise de l\'appel ?')">
                            <i class="fas fa-lock-open"></i>
                            <span>{{ __('Réouvrir la séance') }}</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <div>
        @include('PkgAbsences::presence._index', [
            'isMany' => true,
            'contextKey' => $contextKeyShow,
            'presence_scope' => ['seance_formation_id' => $itemSeanceFormation->id],
            'scope' => ['seance_formation_id' => $itemSeanceFormation->id],
            'lockedFields' => ['seance_formation_id'],
            'seanceFormations' => $seanceFormations ?? collect(),
            'apprenants' => $apprenants ?? collect(),
            'presencePermissions' => $presencePermissions ?? [],
        ])
    </div>
</div>

<script>
window.seanceFormationShowPage = window.seanceFormationShowPage || function (cfg) {
    return {
        counts: cfg.counts || {},
        estCloturee: Boolean(cfg.estCloturee),
        forcerConfirmation: Boolean(cfg.forcerConfirmation),
        estSeanceEnCours: Boolean(cfg.estSeanceEnCours),
        busy: false,
        _timer: null,
        init() {
            window.addEventListener('pkgabsences:presence-updated', () => this.refreshAll());
            this._timer = window.setInterval(() => this.refreshAll(), 3000);
        },
        destroy() {
            if (this._timer) window.clearInterval(this._timer);
        },
        async runAction(url, confirmMsg = null) {
            if (!url || this.busy) return;
            if (confirmMsg && !window.confirm(confirmMsg)) return;
            this.busy = true;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({}),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    throw new Error(payload.message || 'Erreur lors de la mise à jour.');
                }
                if (window.Alpine?.store('activeUi')?.notify && payload.message) {
                    window.Alpine.store('activeUi').notify({ type: 'success', message: payload.message });
                }
                await this.refreshAll();
            } catch (err) {
                if (window.Alpine?.store('activeUi')?.notify) {
                    window.Alpine.store('activeUi').notify({ type: 'danger', message: err.message || 'Erreur réseau.' });
                }
            } finally {
                this.busy = false;
            }
        },
        async refreshAll() {
            const gridEl = document.getElementById(cfg.presenceChannel + '-crud');
            if (gridEl && window.Alpine) {
                const grid = window.Alpine.$data(gridEl);
                if (grid && typeof grid.fetchItems === 'function') {
                    grid.fetchItems(false);
                }
            }
            try {
                const res = await fetch(cfg.showJsonUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;
                const payload = await res.json();
                if (payload.statutCounts) this.counts = payload.statutCounts;
                if (payload.item) {
                    this.estCloturee = Boolean(payload.item.est_cloturee);
                    this.forcerConfirmation = Boolean(payload.item.forcer_confirmation_apprenant);
                }
                if (payload.estSeanceEnCours !== undefined) {
                    this.estSeanceEnCours = Boolean(payload.estSeanceEnCours);
                }
            } catch (_) {}
        },
    };
};
</script>
@endsection
