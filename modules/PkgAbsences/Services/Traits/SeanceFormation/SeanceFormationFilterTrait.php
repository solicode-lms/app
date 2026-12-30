<?php

namespace Modules\PkgAbsences\Services\Traits\SeanceFormation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Trait dédié au filtrage stateless V3 et au cloisonnement par rôle des séances de formation.
 */
trait SeanceFormationFilterTrait
{
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => 'Date',
            'field' => 'date_seance',
            'type' => 'Date',
        ];

        $this->fieldsFilterable[] = [
            'label' => 'Période',
            'field' => 'date_debut',
            'type' => 'DateRange',
            'options' => [
                'start_field' => 'date_debut',
                'end_field' => 'date_fin',
            ],
        ];

        $seanceOptions = collect(app(SeanceService::class)->getSeances())
            ->map(fn ($s) => ['id' => $s['id'], 'label' => $s['nom']])
            ->values()
            ->all();

        $this->fieldsFilterable[] = [
            'label' => 'Créneau (S1/S2/S3)',
            'field' => 'seancePlanning.code_seance',
            'type' => 'ManyToOne',
            'options' => $seanceOptions,
        ];

        $user = Auth::user();
        $isRootOrAdmin = $user && $user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE, Role::SURVEILLANT_GENERAL_ROLE]);
        $isFormateur = $user && $user->hasRole(Role::FORMATEUR_ROLE) && !$isRootOrAdmin;

        if ($isFormateur) {
            $groupes = $user->formateur
                ? $user->formateur->groupes()->orderBy('nom')->get()
                : collect();

            if ($groupes->count() > 1) {
                $this->fieldsFilterable[] = $this->generateRelationFilter(
                    'Groupes',
                    'seancePlanning.groupe_id',
                    Groupe::class,
                    'code',
                    'id',
                    $groupes
                );
            }
        } else {
            $groupes = app(GroupeService::class)->all();
            if ($groupes->count() > 0) {
                $this->fieldsFilterable[] = $this->generateRelationFilter(
                    'Groupes',
                    'seancePlanning.groupe_id',
                    Groupe::class,
                    'code',
                    'id',
                    $groupes
                );
            }

            $formateurs = app(FormateurService::class)->all();
            if ($formateurs->count() > 0) {
                $this->fieldsFilterable[] = $this->generateRelationFilter(
                    'Formateurs',
                    'seancePlanning.emploiTemps.formateur_id',
                    Formateur::class,
                    'nom',
                    'id',
                    $formateurs
                );
            }
        }

        $this->fieldsFilterable[] = [
            'label' => 'État',
            'field' => 'etat_seance',
            'type' => 'ManyToOne',
            'options' => [
                ['id' => 'ouverte', 'label' => 'Ouverte'],
                ['id' => 'cloturee', 'label' => 'Clôturée'],
                ['id' => 'a_verifier', 'label' => 'Avec présences à vérifier'],
            ],
        ];

        $this->fieldsFilterable[] = [
            'label' => 'Origine',
            'field' => 'mode_creation',
            'type' => 'ManyToOne',
            'options' => [
                ['id' => 'auto', 'label' => 'Automatique'],
                ['id' => 'manuelle', 'label' => 'Manuelle'],
            ],
        ];
    }

    /**
     * Cloisonne les séances de formation pour le rôle formateur de façon stateless (`Base3Service`).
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

        if ($user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');

            return $formateurId
                ? $query->whereHas('seancePlanning.emploiTemps', fn (Builder $q) => $q->where('formateur_id', (int) $formateurId))
                : $query->whereRaw('1 = 0');
        }

        return parent::applyOwnershipScope($query);
    }

    /**
     * Intercepte les filtres personnalisés (`date_seance`, `date_debut`, `date_fin`, `etat_seance`, `mode_creation`).
     */
    public function filter(Builder $builder, $model, array $filterVariables): void
    {
        $dateDebut = $filterVariables['date_debut'] ?? null;
        $dateFin = $filterVariables['date_fin'] ?? null;
        $dateSeance = $filterVariables['date_seance'] ?? null;
        $etat = $filterVariables['etat_seance'] ?? null;
        $modeCreation = $filterVariables['mode_creation'] ?? null;

        unset(
            $filterVariables['date_debut'],
            $filterVariables['date_fin'],
            $filterVariables['date_seance'],
            $filterVariables['etat_seance'],
            $filterVariables['mode_creation']
        );

        parent::filter($builder, $model, $filterVariables);

        if (!empty($dateDebut)) {
            $builder->whereDate('seance_formations.date_seance', '>=', $dateDebut);
        }

        if (!empty($dateFin)) {
            $builder->whereDate('seance_formations.date_seance', '<=', $dateFin);
        }

        if (!empty($dateSeance)) {
            $builder->whereDate('seance_formations.date_seance', $dateSeance);
        }

        if ($etat === 'ouverte') {
            $builder->where('seance_formations.est_cloturee', false);
        } elseif ($etat === 'cloturee') {
            $builder->where('seance_formations.est_cloturee', true);
        } elseif ($etat === 'a_verifier') {
            $builder->where('seance_formations.est_cloturee', false)
                ->whereHas('presences', fn (Builder $q) => $q->whereNotNull('confirme_apprenant_at')->whereNull('est_present'));
        }

        if (!empty($modeCreation) && Schema::hasColumn('seance_formations', 'est_creee_automatiquement')) {
            if ($modeCreation === 'auto') {
                $builder->where('seance_formations.est_creee_automatiquement', true);
            } elseif ($modeCreation === 'manuelle') {
                $builder->where('seance_formations.est_creee_automatiquement', false);
            }
        }
    }
}
