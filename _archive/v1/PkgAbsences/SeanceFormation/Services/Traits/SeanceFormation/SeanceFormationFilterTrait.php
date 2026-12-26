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
 * Trait dédié au filtrage TableUI/FilterUI des séances de formation.
 */
trait SeanceFormationFilterTrait
{
    public function initFieldsFilterable()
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
        $isRootOrAdmin = $user && $user->hasAnyRole(['root', Role::ADMIN_ROLE]);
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

    protected function appliquerFiltresPersonnalises(Builder $builder): void
    {
        $filterVariables = $this->viewState->getFilterVariables($this->modelName);

        $dateDebut = $filterVariables['date_debut'] ?? null;
        if (!empty($dateDebut)) {
            $builder->whereDate('seance_formations.date_seance', '>=', $dateDebut);
        }

        $dateFin = $filterVariables['date_fin'] ?? null;
        if (!empty($dateFin)) {
            $builder->whereDate('seance_formations.date_seance', '<=', $dateFin);
        }

        $dateSeance = $filterVariables['date_seance'] ?? null;
        if (!empty($dateSeance)) {
            $builder->whereDate('seance_formations.date_seance', $dateSeance);
        }

        $etat = $filterVariables['etat_seance'] ?? null;
        if ($etat === 'ouverte') {
            $builder->where('seance_formations.est_cloturee', false);
        } elseif ($etat === 'cloturee') {
            $builder->where('seance_formations.est_cloturee', true);
        } elseif ($etat === 'a_verifier') {
            $builder->where('seance_formations.est_cloturee', false)
                ->whereHas('presences', fn (Builder $q) => $q->whereNotNull('confirme_apprenant_at')->whereNull('est_present'));
        }

        $modeCreation = $filterVariables['mode_creation'] ?? null;
        if (Schema::hasColumn('seance_formations', 'est_creee_automatiquement')) {
            if ($modeCreation === 'auto') {
                $builder->where('seance_formations.est_creee_automatiquement', true);
            } elseif ($modeCreation === 'manuelle') {
                $builder->where('seance_formations.est_creee_automatiquement', false);
            }
        }
    }
}
