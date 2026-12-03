<?php

namespace Modules\PkgAbsences\Services\Traits\SeanceFormation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;

/**
 * Trait dédié au filtrage TableUI/FilterUI des séances de formation.
 */
trait SeanceFormationFilterTrait
{
    public function initFieldsFilterable()
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => 'Date de séance',
            'field' => 'date_seance',
            'type' => 'Date',
        ];

        $this->fieldsFilterable[] = [
            'label' => 'État',
            'field' => 'etat_seance',
            'type' => 'ManyToOne',
            'options' => [
                ['id' => 'ouverte', 'label' => 'Ouverte'],
                ['id' => 'cloturee', 'label' => 'Clôturée'],
            ],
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

            return;
        }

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
    }

    protected function appliquerFiltresPersonnalises(Builder $builder): void
    {
        $filterVariables = $this->viewState->getFilterVariables($this->modelName);

        $dateSeance = $filterVariables['date_seance'] ?? null;
        if (!empty($dateSeance)) {
            $builder->whereDate('seance_formations.date_seance', $dateSeance);
        }

        $etat = $filterVariables['etat_seance'] ?? null;
        if ($etat === 'ouverte') {
            $builder->where('seance_formations.est_cloturee', false);
        } elseif ($etat === 'cloturee') {
            $builder->where('seance_formations.est_cloturee', true);
        }
    }
}
