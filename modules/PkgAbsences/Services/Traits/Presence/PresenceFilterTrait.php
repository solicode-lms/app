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
 * Trait dédié au filtrage stateless V3 et au cloisonnement des présences par rôle.
 */
trait PresenceFilterTrait
{
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $user = Auth::user();
        $isRootOrAdmin = $user && $user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE, Role::SURVEILLANT_GENERAL_ROLE]);
        $isApprenant = $user && $user->hasRole(Role::APPRENANT_ROLE) && !$isRootOrAdmin;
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
     * Applique le cloisonnement par rôle de façon stateless (`Base3Service`).
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if (!$user || $user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE, Role::SURVEILLANT_GENERAL_ROLE])) {
            return $query;
        }

        if ($user->hasRole(Role::APPRENANT_ROLE) && !$user->hasRole(Role::FORMATEUR_ROLE)) {
            $apprenantId = $user->apprenant?->id ?? session('apprenant_id');

            return $apprenantId
                ? $query->where('presences.apprenant_id', (int) $apprenantId)
                : $query->whereRaw('1 = 0');
        }

        if ($user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');

            return $formateurId
                ? $query->whereHas('seanceFormation.seancePlanning.emploiTemps', function (Builder $q) use ($formateurId) {
                    $q->where('formateur_id', (int) $formateurId);
                })
                : $query->whereRaw('1 = 0');
        }

        return parent::applyOwnershipScope($query);
    }

    /**
     * Intercepte les filtres virtuels (`date_debut`, `date_fin`, `statut_calcule`) avant `parent::filter()`.
     */
    public function filter(Builder $builder, $model, array $filterVariables): void
    {
        $dateDebut = $filterVariables['date_debut'] ?? null;
        $dateFin = $filterVariables['date_fin'] ?? null;
        $statut = $filterVariables['statut_calcule'] ?? null;

        unset(
            $filterVariables['date_debut'],
            $filterVariables['date_fin'],
            $filterVariables['statut_calcule']
        );

        parent::filter($builder, $model, $filterVariables);

        if (!empty($dateDebut)) {
            $builder->whereHas('seanceFormation', fn (Builder $q) => $q->whereDate('date_seance', '>=', $dateDebut));
        }

        if (!empty($dateFin)) {
            $builder->whereHas('seanceFormation', fn (Builder $q) => $q->whereDate('date_seance', '<=', $dateFin));
        }

        if (!empty($statut)) {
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
}
