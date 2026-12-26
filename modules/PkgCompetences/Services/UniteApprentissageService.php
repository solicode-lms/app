<?php

namespace Modules\PkgCompetences\Services;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\Traits\V1CompatibilityTrait;
use Modules\PkgCompetences\Services\Base\BaseUniteApprentissageService;

/**
 * Service métier UniteApprentissage — architecture V3 (Base3Service + V1CompatibilityTrait).
 */
class UniteApprentissageService extends BaseUniteApprentissageService
{
    use V1CompatibilityTrait;

    protected $dataSources = [
        'uaNonAlignee' => [
            'title' => "Unité d'apprentissage non alignée",
            'method' => 'uniteApprentissageNonAligneeQuery',
        ],
    ];

    /**
     * Tri par défaut par code croissant.
     */
    public function defaultSort($query)
    {
        return $query
            ->select('unite_apprentissages.*')
            ->join('micro_competences', 'unite_apprentissages.micro_competence_id', '=', 'micro_competences.id')
            ->join('competences', 'micro_competences.competence_id', '=', 'competences.id')
            ->orderBy('unite_apprentissages.code', 'asc');
    }

    public function uniteApprentissageNonAligneeQuery(): Builder
    {
        $query = $this->model
            ->newQuery()
            ->whereNotExists(function ($sub) {
                $sub->selectRaw(1)
                    ->from('alignement_uas')
                    ->whereColumn('alignement_uas.unite_apprentissage_id', 'unite_apprentissages.id');
            });

        if (Auth::user()?->hasRole('formateur')) {
            $formateurId = Auth::user()->formateur?->id;

            if ($formateurId !== null) {
                $query->whereExists(function ($sub) use ($formateurId) {
                    $sub->selectRaw(1)
                        ->from('formateur_groupe')
                        ->join('groupes', 'groupes.id', '=', 'formateur_groupe.groupe_id')
                        ->join('filieres', 'filieres.id', '=', 'groupes.filiere_id')
                        ->join('modules', 'modules.filiere_id', '=', 'filieres.id')
                        ->join('competences', 'competences.module_id', '=', 'modules.id')
                        ->join('micro_competences', 'micro_competences.competence_id', '=', 'competences.id')
                        ->where('formateur_groupe.formateur_id', $formateurId);
                });
            }
        }

        return $query;
    }

    public function getUaNonAlignee(): array
    {
        return $this->uniteApprentissageNonAligneeQuery()
            ->with('microCompetence')
            ->get()
            ->map(function ($entity) {
                return [
                    'nom' => $entity->nom,
                    'code' => $entity->code,
                    'micro_competence' => $entity->microCompetence?->titre,
                ];
            })
            ->toArray();
    }
}
