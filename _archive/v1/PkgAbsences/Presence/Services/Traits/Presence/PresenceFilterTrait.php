<?php

namespace Modules\PkgAbsences\Services\Traits\Presence;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Trait dédié au filtrage TableUI/FilterUI et au cloisonnement des présences par rôle.
 */
trait PresenceFilterTrait
{
    public function initFieldsFilterable()
    {
        $scopeVariables = $this->viewState->getScopeVariables('presence');
        $this->fieldsFilterable = [];

        if (!array_key_exists('seance_formation_id', $scopeVariables)) {
            $user = Auth::user();
            $isRootOrAdmin = $user && $user->hasAnyRole(['root', Role::ADMIN_ROLE]);
            $isApprenant = $user && $user->hasRole(Role::APPRENANT_ROLE);
            $isFormateur = $user && $user->hasRole(Role::FORMATEUR_ROLE) && !$isRootOrAdmin;

            $this->fieldsFilterable[] = [
                'label' => 'Date début',
                'field' => 'date_debut',
                'type' => 'Date',
            ];

            $this->fieldsFilterable[] = [
                'label' => 'Date fin',
                'field' => 'date_fin',
                'type' => 'Date',
            ];

            $seanceOptions = collect(app(SeanceService::class)->getSeances())
                ->map(fn ($s) => ['id' => $s['id'], 'label' => $s['nom']])
                ->values()
                ->all();

            $this->fieldsFilterable[] = [
                'label' => 'Séance (S1/S2/S3)',
                'field' => 'seanceFormation.seancePlanning.code_seance',
                'type' => 'ManyToOne',
                'options' => $seanceOptions,
            ];

            if (!$isApprenant) {
                $groupes = $isFormateur
                    ? ($user->formateur ? $user->formateur->groupes()->orderBy('nom')->get() : collect())
                    : app(GroupeService::class)->all();

                if ($groupes->count() > ($isFormateur ? 1 : 0)) {
                    $this->fieldsFilterable[] = $this->generateRelationFilter(
                        'Groupes',
                        'seanceFormation.seancePlanning.groupe_id',
                        Groupe::class,
                        'code',
                        'id',
                        $groupes
                    );
                }
            }

            if ($isApprenant) {
                $apprenantId = (int) ($user->apprenant?->id ?? session('apprenant_id') ?? 0);
                $formateurs = collect();
                if ($apprenantId > 0) {
                    $presenceFormateurIds = Presence::query()
                        ->where('apprenant_id', $apprenantId)
                        ->join('seance_formations', 'seance_formations.id', '=', 'presences.seance_formation_id')
                        ->join('seance_plannings', 'seance_plannings.id', '=', 'seance_formations.seance_planning_id')
                        ->join('emploi_temps', 'emploi_temps.id', '=', 'seance_plannings.emploi_temps_id')
                        ->distinct()
                        ->pluck('emploi_temps.formateur_id');

                    $formateurs = Formateur::query()
                        ->where(function (Builder $q) use ($presenceFormateurIds, $apprenantId) {
                            $q->whereIn('formateurs.id', $presenceFormateurIds)
                                ->orWhereHas('groupes.apprenants', fn (Builder $aq) => $aq->where('apprenants.id', $apprenantId));
                        })
                        ->orderBy('nom')
                        ->get();
                }

                if ($formateurs->count() > 1) {
                    $this->fieldsFilterable[] = $this->generateRelationFilter(
                        'Formateurs',
                        'seanceFormation.seancePlanning.emploiTemps.formateur_id',
                        Formateur::class,
                        'nom',
                        'id',
                        $formateurs
                    );
                }
            } elseif (!$isFormateur) {
                $formateurs = app(FormateurService::class)->all();
                if ($formateurs->count() > 0) {
                    $this->fieldsFilterable[] = $this->generateRelationFilter(
                        'Formateurs',
                        'seanceFormation.seancePlanning.emploiTemps.formateur_id',
                        Formateur::class,
                        'nom',
                        'id',
                        $formateurs
                    );
                }
            }
        }

        if (!array_key_exists('apprenant_id', $scopeVariables)) {
            $user = Auth::user();
            if (!$user || !$user->hasRole(Role::APPRENANT_ROLE)) {
                $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
                $apprenants = app(ApprenantService::class)->getByIds($apprenantIds);

                $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                    'Apprenants',
                    'apprenant_id',
                    Apprenant::class,
                    'nom',
                    $apprenants
                );
            }
        }

        $statutOptions = collect($this->getStatutOptions())
            ->map(fn ($opt) => ['id' => $opt['code'], 'label' => $opt['label']])
            ->values()
            ->all();

        $this->fieldsFilterable[] = [
            'label' => 'État de présence',
            'field' => 'statut_calcule',
            'type' => 'ManyToOne',
            'options' => $statutOptions,
        ];
    }

    /**
     * Applique le cloisonnement par rôle (apprenant / formateur) et le filtre calculé sur le statut.
     */
    public function allQuery(array $params = [], $query = null): Builder
    {
        $builder = parent::allQuery($params, $query);

        $this->appliquerCloisonnementRole($builder);
        $this->appliquerFiltrePlageDates($builder);
        $this->appliquerFiltreStatutCalcule($builder);

        return $builder;
    }

    protected function appliquerFiltrePlageDates(Builder $builder): void
    {
        $filterVariables = $this->viewState->getFilterVariables($this->modelName);
        $dateDebut = $filterVariables['date_debut'] ?? null;
        $dateFin = $filterVariables['date_fin'] ?? null;

        if (!empty($dateDebut)) {
            $builder->whereHas('seanceFormation', fn (Builder $q) => $q->whereDate('date_seance', '>=', $dateDebut));
        }

        if (!empty($dateFin)) {
            $builder->whereHas('seanceFormation', fn (Builder $q) => $q->whereDate('date_seance', '<=', $dateFin));
        }
    }

    protected function appliquerCloisonnementRole(Builder $builder): void
    {
        $user = Auth::user();
        if (!$user || $user->hasRole('root')) {
            return;
        }

        if ($user->hasRole(Role::APPRENANT_ROLE)) {
            $apprenantId = $user->apprenant?->id ?? session('apprenant_id');
            if ($apprenantId) {
                $builder->where('presences.apprenant_id', (int) $apprenantId);
            } else {
                $builder->whereRaw('1 = 0');
            }
            return;
        }

        if ($user->hasRole(Role::FORMATEUR_ROLE) && !$user->hasRole(Role::ADMIN_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');
            if ($formateurId) {
                $builder->whereHas('seanceFormation.seancePlanning.emploiTemps', function (Builder $q) use ($formateurId) {
                    $q->where('formateur_id', (int) $formateurId);
                });
            } else {
                $builder->whereRaw('1 = 0');
            }
        }
    }

    protected function appliquerFiltreStatutCalcule(Builder $builder): void
    {
        $filterVariables = $this->viewState->getFilterVariables($this->modelName);
        $statut = $filterVariables['statut_calcule'] ?? null;

        if (empty($statut)) {
            return;
        }

        match ($statut) {
            self::STATUT_PRESENT => $builder->where('presences.est_present', true),
            self::STATUT_A_VERIFIER => $builder
                ->whereNull('presences.est_present')
                ->whereNotNull('presences.confirme_apprenant_at'),
            self::STATUT_EN_ATTENTE => $builder
                ->whereNull('presences.est_present')
                ->whereNull('presences.confirme_apprenant_at')
                ->whereHas('seanceFormation', fn (Builder $q) => $q->where('est_cloturee', false)),
            self::STATUT_ABSENT => $builder->where(function (Builder $q) {
                $q->where('presences.est_present', false)
                    ->orWhere(function (Builder $q2) {
                        $q2->whereNull('presences.est_present')
                            ->whereNull('presences.confirme_apprenant_at')
                            ->whereHas('seanceFormation', fn (Builder $sf) => $sf->where('est_cloturee', true));
                    });
            }),
            default => null,
        };
    }
}
