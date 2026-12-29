@extends('layouts.admin-tw')

@section('title', __('Paramétrage — Tableau de bord des Apprenants'))

@section('content')
<div class="space-y-4">
    {{-- En-tête de page --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="flex items-center gap-2 text-lg font-semibold" style="color: var(--aui-text);">
                <i class="fas fa-sliders-h" style="color: var(--aui-brand);"></i>
                <span>{{ __('Paramétrage — Tableau de bord des Apprenants') }}</span>
            </h1>
            <p class="mt-0.5 text-xs" style="color: var(--aui-text-muted);">
                {{ __('Définissez le Projet Actif par défaut et les widgets actifs ou obligatoires pour chaque groupe.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($summary['first_apprenant_id']))
                <a href="{{ route('widgetUtilisateurs.index', ['apprenant_id' => $summary['first_apprenant_id'], 'groupe_id' => $summary['groupe_id']]) }}"
                   class="aui-btn aui-btn-soft aui-btn-sm">
                    <i class="fas fa-eye"></i>
                    <span>{{ __('Aperçu apprenant') }}</span>
                </a>
            @endif
            <a href="{{ route('widgetUtilisateurs.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm">
                <i class="fas fa-arrow-left"></i>
                <span>{{ __('Retour au tableau de bord') }}</span>
            </a>
        </div>
    </div>

    @if(!$tablesReady)
        <x-ui.alert tone="warning">
            <i class="fas fa-exclamation-triangle mr-1.5"></i>
            {{ __('Les tables de configuration ne sont pas encore créées. Exécutez php artisan migrate.') }}
        </x-ui.alert>
    @endif

    @if($groupes->isEmpty())
        <x-ui.empty-state
            icon="fas fa-users"
            :title="__('Aucun groupe disponible')"
            :description="__('Aucun groupe n\'est actuellement rattaché à votre profil.')"
        />
    @else
        @if($groupes->count() > 1)
            <div class="aui-card px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-1 text-xs font-semibold" style="color: var(--aui-text-muted);">
                        <i class="fas fa-users mr-1"></i>{{ __('Cohorte (Groupe) :') }}
                    </span>
                    @foreach($groupes as $grp)
                        @php $isSelected = $selectedGroupe && (int) $selectedGroupe->id === (int) $grp->id; @endphp
                        <a href="{{ route('widgetUtilisateurs.groupeDashboard.index', ['groupe_id' => $grp->id]) }}"
                           class="aui-btn aui-btn-sm {{ $isSelected ? 'aui-btn-primary' : 'aui-btn-secondary' }}">
                            {{ $grp->code ?: $grp->nom }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($summary)
            <script type="application/json" id="groupe-dashboard-config-data">@json($summary)</script>

            <div class="space-y-4" x-data="{
                summary: JSON.parse(document.getElementById('groupe-dashboard-config-data').textContent || '{}'),
                selectedProjetId: @js($summary['projet_actif_id'] ? (string) $summary['projet_actif_id'] : ''),
                sectionFilter: '',
                searchQuery: '',
                savingProjet: false,
                savingSound: false,
                savingWidgetId: null,
                projetUrl: @js(route('widgetUtilisateurs.groupeDashboard.projetActif')),
                soundUrl: @js(route('widgetUtilisateurs.groupeDashboard.notificationSound')),
                ruleUrl: @js(route('widgetUtilisateurs.groupeDashboard.widgetRule')),
                csrfToken: document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '',
                notify(type, message) {
                    if (window.GappUI?.Notifier && typeof window.GappUI.Notifier[type] === 'function') {
                        window.GappUI.Notifier[type](message);
                    } else if (window.Alpine?.store?.('activeUi')) {
                        window.Alpine.store('activeUi').notify(type === 'error' ? 'danger' : type, message);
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
                async toggleNotificationSound(muted) {
                    this.savingSound = true;
                    try {
                        const res = await fetch(this.soundUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({
                                groupe_id: Number(this.summary.groupe_id),
                                is_notifications_sound_muted: Boolean(muted),
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) throw new Error(data.message || 'Erreur lors de la sauvegarde');
                        if (data.summary) {
                            this.summary = data.summary;
                        }
                        this.notify('success', data.message || 'Réglage sonore enregistré.');
                    } catch (e) {
                        this.notify('error', e.message || 'Erreur');
                    } finally {
                        this.savingSound = false;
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
                <div class="aui-card overflow-hidden">
                    <div class="aui-card-header flex-wrap">
                        <h3 class="flex items-center gap-2 text-sm font-semibold" style="color: var(--aui-text);">
                            <i class="fas fa-laptop-code" style="color: var(--aui-brand);"></i>
                            <span>{{ __('Projet Actif par défaut') }} — <strong x-text="summary.groupe_code"></strong></span>
                        </h3>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="summary.seance_ouverte_code">
                                <span class="aui-badge aui-badge-warning">
                                    <i class="fas fa-clock mr-1"></i>{{ __('Séance ouverte :') }} <span x-text="summary.seance_ouverte_code"></span>
                                </span>
                            </template>
                            <span class="aui-badge aui-badge-neutral aui-tabular">
                                <i class="fas fa-user-graduate mr-1"></i><span x-text="summary.apprenants_count"></span> {{ __('apprenant(s)') }}
                            </span>
                            <template x-if="summary.updated_at_label">
                                <span class="text-xs" style="color: var(--aui-text-muted);">
                                    {{ __('Maj :') }} <span x-text="summary.updated_at_label"></span>
                                    <template x-if="summary.updated_by_name">
                                        <span> · <span x-text="summary.updated_by_name"></span></span>
                                    </template>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="aui-card-body">
                        <div class="grid grid-cols-1 items-end gap-4 md:grid-cols-12">
                            <div class="md:col-span-6">
                                <label for="groupe-projet-actif-select" class="aui-label">
                                    {{ __('Session (Projet) affichée par défaut à chaque ouverture chez les apprenants') }}
                                </label>
                                <select id="groupe-projet-actif-select"
                                        class="aui-select aui-select-sm"
                                        x-model="selectedProjetId"
                                        :disabled="savingProjet"
                                        @change="saveProjetActif()">
                                    <option value="">{{ __('Aucun — vision globale par défaut') }}</option>
                                    <template x-for="prj in (summary.projets || [])" :key="'p-' + prj.projet_id">
                                        <option :value="String(prj.projet_id)"
                                                x-text="prj.titre + ' (Seuil LC : ' + prj.seuil_live_coding + '%)'"></option>
                                    </template>
                                </select>
                                <p class="mt-1.5 text-xs" style="color: var(--aui-text-muted);">
                                    {{ __("L'apprenant peut changer de projet ou tout afficher temporairement. À sa prochaine ouverture, le tableau de bord revient sur ce Projet Actif.") }}
                                </p>
                            </div>

                            <div class="space-y-2 md:col-span-6">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="aui-badge aui-badge-info aui-tabular">
                                        {{ __('Actifs :') }} <span x-text="summary.active_widgets_count + '/' + summary.total_widgets_count"></span>
                                    </span>
                                    <span class="aui-badge aui-badge-brand aui-tabular">
                                        <i class="fas fa-lock mr-1"></i>{{ __('Obligatoires :') }} <span x-text="summary.obligatoires_count"></span>
                                    </span>
                                    <template x-if="summary.active_projet_seuil_lc !== null">
                                        <span class="aui-badge aui-badge-neutral aui-tabular">
                                            {{ __('Seuil Live Coding :') }} <span x-text="summary.active_projet_seuil_lc + '%'"></span>
                                        </span>
                                    </template>
                                    <template x-if="summary.total_hidden_overrides > 0">
                                        <span class="aui-badge aui-badge-warning aui-tabular">
                                            <i class="fas fa-eye-slash mr-1"></i><span x-text="summary.total_hidden_overrides"></span> {{ __('masquage(s) apprenants') }}
                                        </span>
                                    </template>
                                </div>

                                <template x-if="summary.projet_actif_id && summary.missing_rp_count > 0">
                                    <div class="rounded-lg border px-3 py-2 text-xs"
                                         style="background-color: var(--aui-status-warning-bg); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>
                                        <span x-text="summary.missing_rp_count"></span>
                                        {{ __("apprenant(s) du groupe n'ont pas encore de réalisation sur ce projet actif.") }}
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Carte 2 : Audio & Notifications du groupe --}}
                <div class="aui-card overflow-hidden">
                    <div class="aui-card-header flex-wrap">
                        <h3 class="flex items-center gap-2 text-sm font-semibold" style="color: var(--aui-text);">
                            <i class="fas fa-volume-mute" style="color: var(--aui-brand);"></i>
                            <span>{{ __('Audio & Notifications du groupe') }} — <strong x-text="summary.groupe_code"></strong></span>
                        </h3>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="summary.is_notifications_sound_muted">
                                <span class="aui-badge aui-badge-amber">
                                    <i class="fas fa-volume-mute mr-1"></i>{{ __('Son coupé pour tout le groupe') }}
                                </span>
                            </template>
                            <template x-if="!summary.is_notifications_sound_muted">
                                <span class="aui-badge aui-badge-success">
                                    <i class="fas fa-volume-up mr-1"></i>{{ __('Son autorisé') }}
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="aui-card-body">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div class="space-y-1">
                                <label for="sw-groupe-notif-sound" class="text-sm font-medium" style="color: var(--aui-text);">
                                    {{ __('Couper le son des notifications pour tous les apprenants du groupe') }}
                                </label>
                                <p class="text-xs" style="color: var(--aui-text-muted);">
                                    {{ __("Utile pendant une séance calme, un examen ou un Live Coding. Les apprenants verront que le formateur a coupé le son sans perdre leur préférence personnelle.") }}
                                </p>
                                <template x-if="summary.is_notifications_sound_muted && summary.sound_muted_by_name">
                                    <p class="text-xs font-medium" style="color: var(--aui-status-amber-text);">
                                        <i class="fas fa-user-check mr-1"></i>
                                        {{ __('Coupé par') }} <span x-text="summary.sound_muted_by_name"></span>
                                        <template x-if="summary.sound_muted_at_label">
                                            <span> · <span x-text="summary.sound_muted_at_label"></span></span>
                                        </template>
                                    </p>
                                </template>
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                <span class="text-xs font-medium" style="color: var(--aui-text-secondary);"
                                      x-text="summary.is_notifications_sound_muted ? '{{ __('Muet') }}' : '{{ __('Actif') }}'"></span>
                                <input type="checkbox"
                                       class="aui-switch"
                                       id="sw-groupe-notif-sound"
                                       :checked="Boolean(summary.is_notifications_sound_muted)"
                                       :disabled="savingSound"
                                       @change="toggleNotificationSound($event.target.checked)">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Carte 3 : Widgets du Tableau de bord Apprenant --}}
                <div class="aui-card overflow-hidden">
                    <div class="aui-card-header flex-wrap">
                        <h3 class="flex items-center gap-2 text-sm font-semibold" style="color: var(--aui-text);">
                            <i class="fas fa-th-large" style="color: var(--aui-brand);"></i>
                            <span>{{ __('Widgets du Tableau de bord Apprenant') }}</span>
                        </h3>

                        <div class="flex flex-wrap items-center gap-2">
                            <select class="aui-select aui-select-sm w-48" x-model="sectionFilter">
                                <option value="">{{ __('Toutes sections') }}</option>
                                @foreach($sections as $sec)
                                    <option value="{{ $sec['value'] }}">{{ $sec['label'] }}</option>
                                @endforeach
                            </select>
                            <input type="text"
                                   class="aui-input aui-input-sm w-56"
                                   x-model="searchQuery"
                                   placeholder="{{ __('Rechercher un widget...') }}">
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="aui-table w-full">
                            <thead>
                                <tr>
                                    <th>{{ __('Widget') }}</th>
                                    <th class="w-56">{{ __('Section & Type') }}</th>
                                    <th class="w-44 text-center">{{ __('Masqué par') }}</th>
                                    <th class="w-28 text-center">{{ __('Actif') }}</th>
                                    <th class="w-32 text-center">{{ __('Obligatoire') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="w in filteredWidgets" :key="'gw-' + w.id">
                                    <tr :style="w.is_obligatoire
                                            ? { backgroundColor: 'var(--aui-brand-soft)' }
                                            : (!w.is_active ? { opacity: '0.65' } : {})">
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1.5 font-medium" style="color: var(--aui-text);">
                                                <i :class="w.icon || 'fas fa-chart-pie'" style="color: var(--aui-brand);"></i>
                                                <span x-text="w.name"></span>
                                                <template x-if="w.is_obligatoire">
                                                    <span class="aui-badge aui-badge-brand">
                                                        <i class="fas fa-lock mr-1"></i>{{ __('Obligatoire') }}
                                                    </span>
                                                </template>
                                                <template x-if="!w.is_active">
                                                    <span class="aui-badge aui-badge-neutral">{{ __('Désactivé') }}</span>
                                                </template>
                                            </div>
                                            <template x-if="w.definition_metier || w.label">
                                                <div class="mt-0.5 text-xs" style="color: var(--aui-text-muted);" x-text="w.definition_metier || w.label"></div>
                                            </template>
                                        </td>
                                        <td>
                                            <div class="text-xs font-medium" style="color: var(--aui-text);" x-text="w.section_label"></div>
                                            <span class="aui-badge aui-badge-neutral mt-1" x-text="w.type_label"></span>
                                        </td>
                                        <td class="text-center align-middle">
                                            <template x-if="w.hidden_by_count > 0">
                                                <span class="aui-badge aui-badge-warning aui-tabular">
                                                    <i class="fas fa-eye-slash mr-1"></i>
                                                    <span x-text="w.hidden_by_count"></span> {{ __('apprenant(s)') }}
                                                </span>
                                            </template>
                                            <template x-if="!w.hidden_by_count">
                                                <span class="text-xs aui-tabular" style="color: var(--aui-text-muted);">0</span>
                                            </template>
                                        </td>
                                        <td class="text-center align-middle">
                                            <input type="checkbox"
                                                   class="aui-switch"
                                                   :id="'sw-act-' + w.id"
                                                   :checked="w.is_active"
                                                   :disabled="savingWidgetId === w.id"
                                                   @change="updateWidgetRule(w, 'is_active', $event.target.checked)">
                                        </td>
                                        <td class="text-center align-middle">
                                            <input type="checkbox"
                                                   class="aui-switch"
                                                   :id="'sw-obl-' + w.id"
                                                   :checked="w.is_obligatoire"
                                                   :disabled="savingWidgetId === w.id"
                                                   @change="updateWidgetRule(w, 'is_obligatoire', $event.target.checked)">
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="filteredWidgets.length === 0">
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-sm" style="color: var(--aui-text-muted);">
                                            {{ __('Aucun widget apprenant actif trouvé.') }}
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="aui-card-footer text-xs" style="color: var(--aui-text-muted);">
                        <span>
                            <i class="fas fa-info-circle mr-1"></i>
                            {{ __("Un widget marqué Obligatoire est automatiquement activé et ne peut pas être masqué par les apprenants de ce groupe. Désactiver un widget le retire uniquement pour ce groupe.") }}
                        </span>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection
