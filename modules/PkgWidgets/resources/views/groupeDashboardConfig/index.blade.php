@extends('layouts.admin-v3')

@section('title', __('Paramétrage — Tableau de bord des Apprenants'))

@section('content')
<section class="content-header py-2">
    <div class="container-fluid">
        <div class="row align-items-center mb-2">
            <div class="col-md-7">
                <h1 class="mb-1" style="font-size: 1.45rem;">
                    <i class="fas fa-sliders-h text-info mr-2"></i>
                    {{ __('Paramétrage — Tableau de bord des Apprenants') }}
                </h1>
                <p class="text-muted small mb-0">
                    {{ __('Définissez le Projet Actif par défaut et les widgets actifs ou obligatoires pour chaque groupe.') }}
                </p>
            </div>
            <div class="col-md-5 text-md-right mt-2 mt-md-0">
                @if(!empty($summary['first_apprenant_id']))
                    <a href="{{ route('widgetUtilisateurs.index', ['apprenant_id' => $summary['first_apprenant_id'], 'groupe_id' => $summary['groupe_id']]) }}"
                       class="btn btn-sm btn-outline-info mr-1">
                        <i class="fas fa-eye mr-1"></i>{{ __('Aperçu apprenant') }}
                    </a>
                @endif
                <a href="{{ route('widgetUtilisateurs.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left mr-1"></i>{{ __('Retour au tableau de bord') }}
                </a>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @if(!$tablesReady)
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                {{ __('Les tables de configuration ne sont pas encore créées. Exécutez php artisan migrate.') }}
            </div>
        @endif

        @if($groupes->isEmpty())
            <div class="callout callout-info">
                <h5><i class="fas fa-info-circle mr-1"></i>{{ __('Aucun groupe disponible') }}</h5>
                <p class="mb-0 text-muted">{{ __("Aucun groupe n'est actuellement rattaché à votre profil.") }}</p>
            </div>
        @else
            @if($groupes->count() > 1)
                <div class="card card-body py-2 px-3 mb-3">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                        <span class="small font-weight-bold text-muted mr-2">
                            <i class="fas fa-users mr-1"></i>{{ __('Cohorte (Groupe) :') }}
                        </span>
                        @foreach($groupes as $grp)
                            @php $isSelected = $selectedGroupe && (int) $selectedGroupe->id === (int) $grp->id; @endphp
                            <a href="{{ route('widgetUtilisateurs.groupeDashboard.index', ['groupe_id' => $grp->id]) }}"
                               class="btn btn-sm {{ $isSelected ? 'btn-info' : 'btn-outline-secondary' }}">
                                {{ $grp->code ?: $grp->nom }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($summary)
                <script type="application/json" id="groupe-dashboard-config-data">@json($summary)</script>

                <div x-data="{
                    summary: JSON.parse(document.getElementById('groupe-dashboard-config-data').textContent || '{}'),
                    selectedProjetId: @js($summary['projet_actif_id'] ? (string) $summary['projet_actif_id'] : ''),
                    sectionFilter: '',
                    searchQuery: '',
                    savingProjet: false,
                    savingWidgetId: null,
                    projetUrl: @js(route('widgetUtilisateurs.groupeDashboard.projetActif')),
                    ruleUrl: @js(route('widgetUtilisateurs.groupeDashboard.widgetRule')),
                    csrfToken: document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '',
                    notify(type, message) {
                        if (window.GappUI?.Notifier && typeof window.GappUI.Notifier[type] === 'function') {
                            window.GappUI.Notifier[type](message);
                        } else if (window.toastr && typeof window.toastr[type] === 'function') {
                            window.toastr[type](message);
                        }
                    },
                    get filteredWidgets() {
                        const q = (this.searchQuery || '').trim().toLowerCase();
                        return (this.summary.widgets || []).filter((w) => {
                            if (this.sectionFilter && w.section_value !== this.sectionFilter) return false;
                            if (q && !`${w.name} ${w.label} ${w.section_label} ${w.reference}`.toLowerCase().includes(q)) return false;
                            return true;
                        });
                    },
                    async saveProjetActif() {
                        this.savingProjet = true;
                        try {
                            const res = await fetch(this.projetUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                                body: JSON.stringify({
                                    groupe_id: Number(this.summary.groupe_id),
                                    projet_id: this.selectedProjetId === '' ? null : Number(this.selectedProjetId),
                                }),
                            });
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok) throw new Error(data.message || 'Erreur lors de la sauvegarde');
                            if (data.summary) {
                                this.summary = data.summary;
                                this.selectedProjetId = data.summary.projet_actif_id ? String(data.summary.projet_actif_id) : '';
                            }
                            this.notify('success', data.message || 'Projet actif enregistré.');
                        } catch (e) {
                            this.notify('error', e.message || 'Erreur');
                        } finally {
                            this.savingProjet = false;
                        }
                    },
                    async updateWidgetRule(widget, field, nextValue) {
                        this.savingWidgetId = widget.id;
                        const payload = {
                            groupe_id: Number(this.summary.groupe_id),
                            widget_id: Number(widget.id),
                        };
                        payload[field] = Boolean(nextValue);
                        try {
                            const res = await fetch(this.ruleUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                                body: JSON.stringify(payload),
                            });
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok) throw new Error(data.message || 'Erreur lors de la sauvegarde');
                            if (data.summary) {
                                this.summary = data.summary;
                            }
                            this.notify('success', data.message || 'Règle enregistrée.');
                        } catch (e) {
                            this.notify('error', e.message || 'Erreur');
                        } finally {
                            this.savingWidgetId = null;
                        }
                    }
                }">
                    {{-- Carte 1 : Projet Actif par défaut --}}
                    <div class="card card-outline card-info mb-3">
                        <div class="card-header py-2 d-flex flex-wrap align-items-center justify-content-between">
                            <h3 class="card-title mb-0">
                                <i class="fas fa-laptop-code mr-1 text-info"></i>
                                {{ __('Projet Actif par défaut') }} — <strong x-text="summary.groupe_code"></strong>
                            </h3>
                            <div class="d-flex flex-wrap align-items-center ml-auto" style="gap: 0.4rem;">
                                <template x-if="summary.seance_ouverte_code">
                                    <span class="badge badge-warning text-dark">
                                        <i class="fas fa-clock mr-1"></i>{{ __('Séance ouverte :') }} <span x-text="summary.seance_ouverte_code"></span>
                                    </span>
                                </template>
                                <span class="badge badge-light border">
                                    <i class="fas fa-user-graduate mr-1"></i><span x-text="summary.apprenants_count"></span> {{ __('apprenant(s)') }}
                                </span>
                                <template x-if="summary.updated_at_label">
                                    <span class="small text-muted">
                                        {{ __('Maj :') }} <span x-text="summary.updated_at_label"></span>
                                        <template x-if="summary.updated_by_name">
                                            <span> · <span x-text="summary.updated_by_name"></span></span>
                                        </template>
                                    </span>
                                </template>
                            </div>
                        </div>
                        <div class="card-body py-3">
                            <div class="row align-items-end">
                                <div class="col-md-6">
                                    <label for="groupe-projet-actif-select" class="small font-weight-bold mb-1">
                                        {{ __('Session (Projet) affichée par défaut à chaque ouverture chez les apprenants') }}
                                    </label>
                                    <select id="groupe-projet-actif-select"
                                            class="form-control form-control-sm"
                                            x-model="selectedProjetId"
                                            :disabled="savingProjet"
                                            @change="saveProjetActif()">
                                        <option value="">{{ __('Aucun — vision globale par défaut') }}</option>
                                        <template x-for="prj in (summary.projets || [])" :key="'p-' + prj.projet_id">
                                            <option :value="String(prj.projet_id)"
                                                    x-text="prj.titre + ' (Seuil LC : ' + prj.seuil_live_coding + '%)'"></option>
                                        </template>
                                    </select>
                                    <small class="text-muted d-block mt-1">
                                        {{ __("L'apprenant peut changer de projet ou tout afficher temporairement. À sa prochaine ouverture, le tableau de bord revient sur ce Projet Actif.") }}
                                    </small>
                                </div>
                                <div class="col-md-6 mt-2 mt-md-0">
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.45rem;">
                                        <span class="badge badge-info px-2 py-1">
                                            {{ __('Actifs :') }} <span x-text="summary.active_widgets_count + '/' + summary.total_widgets_count"></span>
                                        </span>
                                        <span class="badge badge-primary px-2 py-1">
                                            <i class="fas fa-lock mr-1"></i>{{ __('Obligatoires :') }} <span x-text="summary.obligatoires_count"></span>
                                        </span>
                                        <template x-if="summary.active_projet_seuil_lc !== null">
                                            <span class="badge badge-secondary px-2 py-1">
                                                {{ __('Seuil Live Coding :') }} <span x-text="summary.active_projet_seuil_lc + '%'"></span>
                                            </span>
                                        </template>
                                        <template x-if="summary.total_hidden_overrides > 0">
                                            <span class="badge badge-warning text-dark px-2 py-1">
                                                <i class="fas fa-eye-slash mr-1"></i><span x-text="summary.total_hidden_overrides"></span> {{ __('masquage(s) apprenants') }}
                                            </span>
                                        </template>
                                    </div>
                                    <template x-if="summary.projet_actif_id && summary.missing_rp_count > 0">
                                        <div class="alert alert-warning py-1 px-2 small mb-0 mt-2">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>
                                            <span x-text="summary.missing_rp_count"></span>
                                            {{ __("apprenant(s) du groupe n'ont pas encore de réalisation sur ce projet actif.") }}
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Carte 2 : Widgets du Tableau de bord Apprenant --}}
                    <div class="card card-outline card-primary">
                        <div class="card-header py-2 d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                            <h3 class="card-title mb-0">
                                <i class="fas fa-th-large mr-1 text-primary"></i>
                                {{ __('Widgets du Tableau de bord Apprenant') }}
                            </h3>
                            <div class="d-flex flex-wrap align-items-center ml-auto" style="gap: 0.4rem;">
                                <select class="form-control form-control-sm" style="width: auto; min-width: 170px;" x-model="sectionFilter">
                                    <option value="">{{ __('Toutes sections') }}</option>
                                    @foreach($sections as $sec)
                                        <option value="{{ $sec['value'] }}">{{ $sec['label'] }}</option>
                                    @endforeach
                                </select>
                                <input type="text"
                                       class="form-control form-control-sm"
                                       style="width: 210px;"
                                       x-model="searchQuery"
                                       placeholder="{{ __('Rechercher un widget...') }}">
                            </div>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-sm table-hover table-bordered mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>{{ __('Widget') }}</th>
                                        <th style="width: 220px;">{{ __('Section & Type') }}</th>
                                        <th style="width: 170px;" class="text-center">{{ __('Masqué par') }}</th>
                                        <th style="width: 110px;" class="text-center">{{ __('Actif') }}</th>
                                        <th style="width: 130px;" class="text-center">{{ __('Obligatoire') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="w in filteredWidgets" :key="'gw-' + w.id">
                                        <tr :class="w.is_obligatoire ? 'table-info' : (!w.is_active ? 'text-muted bg-light' : '')">
                                            <td>
                                                <div class="font-weight-bold text-dark">
                                                    <i :class="(w.icon || 'fas fa-chart-pie') + ' mr-1 text-info'"></i>
                                                    <span x-text="w.name"></span>
                                                    <template x-if="w.is_obligatoire">
                                                        <span class="badge badge-primary ml-1"><i class="fas fa-lock mr-1"></i>{{ __('Obligatoire') }}</span>
                                                    </template>
                                                    <template x-if="!w.is_active">
                                                        <span class="badge badge-secondary ml-1">{{ __('Désactivé') }}</span>
                                                    </template>
                                                </div>
                                                <template x-if="w.definition_metier || w.label">
                                                    <div class="small text-muted" x-text="w.definition_metier || w.label"></div>
                                                </template>
                                            </td>
                                            <td>
                                                <div class="small" x-text="w.section_label"></div>
                                                <span class="badge badge-light border small" x-text="w.type_label"></span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <template x-if="w.hidden_by_count > 0">
                                                    <span class="badge badge-warning text-dark">
                                                        <i class="fas fa-eye-slash mr-1"></i>
                                                        <span x-text="w.hidden_by_count"></span> {{ __('apprenant(s)') }}
                                                    </span>
                                                </template>
                                                <template x-if="!w.hidden_by_count">
                                                    <span class="text-muted small">0</span>
                                                </template>
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="custom-control custom-switch d-inline-block">
                                                    <input type="checkbox"
                                                           class="custom-control-input"
                                                           :id="'sw-act-' + w.id"
                                                           :checked="w.is_active"
                                                           :disabled="savingWidgetId === w.id"
                                                           @change="updateWidgetRule(w, 'is_active', $event.target.checked)">
                                                    <label class="custom-control-label" :for="'sw-act-' + w.id"></label>
                                                </div>
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="custom-control custom-switch d-inline-block">
                                                    <input type="checkbox"
                                                           class="custom-control-input"
                                                           :id="'sw-obl-' + w.id"
                                                           :checked="w.is_obligatoire"
                                                           :disabled="savingWidgetId === w.id"
                                                           @change="updateWidgetRule(w, 'is_obligatoire', $event.target.checked)">
                                                    <label class="custom-control-label" :for="'sw-obl-' + w.id"></label>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="filteredWidgets.length === 0">
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                {{ __('Aucun widget apprenant actif trouvé.') }}
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer small text-muted">
                            <i class="fas fa-info-circle mr-1"></i>
                            {{ __("Un widget marqué Obligatoire est automatiquement activé et ne peut pas être masqué par les apprenants de ce groupe. Désactiver un widget le retire uniquement pour ce groupe.") }}
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
