<?php

namespace Modules\PkgApprenants\Services;

use Illuminate\Support\Facades\Auth;
use Modules\PkgApprenants\Services\Base\BaseGroupeService;

/**
 * Service métier Groupe — architecture V3 (Base3Service).
 */
class GroupeService extends BaseGroupeService
{
    protected array $index_with_relations = ['filiere', 'anneeFormation', 'formateurs'];

    /**
     * Filtre les groupes par critère en limitant au périmètre du formateur connecté si applicable.
     */
    public function getData(string $filter, $value)
    {
        return $this->model::withScope(function () use ($filter, $value) {
            $query = $this->defaultSort(
                $this->applySystemContextScope($this->applyOwnershipScope($this->model->newQuery()))
            );
            $this->filter($query, $this->model, [$filter => $value]);

            $user = Auth::user();
            $isFormateurScoped = $user
                && $user->hasRole('formateur')
                && (!method_exists($user, 'hasAnyRole') || !$user->hasAnyRole([\Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE, 'root']));

            if ($isFormateurScoped) {
                $query->whereHas('formateurs', static function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }

            return $query->get();
        });
    }

    /**
     * Récupère la liste des groupes ayant au moins une affectation de projet contenant des évaluateurs.
     */
    public function getGroupesAvecAffectationProjetEvaluateurs()
    {
        return $this->model::whereHas('affectationProjets.evaluateurs')->get();
    }
}
