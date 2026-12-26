<?php

namespace Modules\PkgApprenants\Services;

use Illuminate\Support\Facades\Hash;
use Modules\Core\Services\Traits\V1CompatibilityTrait;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService\ApprenantServiceWidgets;
use Modules\PkgApprenants\Services\Base\BaseApprenantService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Services\UserService;

/**
 * Service métier Apprenant — architecture V3 (Base3Service + V1CompatibilityTrait).
 */
class ApprenantService extends BaseApprenantService
{
    use ApprenantServiceWidgets;
    use V1CompatibilityTrait;

    protected array $index_with_relations = ['groupes', 'nationalite', 'niveauxScolaire', 'user'];

    protected $dataSources = [
        'apprenantSansTacheEnCours' => [
            'title' => "Apprenants qui n'ont pas de tâches en cours",
            'method' => 'apprenantSansTacheEnCoursQuery',
        ],
        'apprenantAvecTacheEnCours' => [
            'title' => 'Apprenants qui ont des tâches en cours',
            'method' => 'apprenantAvecTacheEnCoursQuery',
        ],
        'apprenantAvecTacheAFaire' => [
            'title' => 'Apprenants qui ont des tâches à faire',
            'method' => 'apprenantAvecTacheAFaireQuery',
        ],
        'apprenantSansTacheAFaire' => [
            'title' => "Apprenants qui n'ont pas de tâches à faire",
            'method' => 'getApprenantSansTacheAFaireQuery',
        ],
        'apprenantSansTacheTerminee7Jours' => [
            'title' => 'Apprenants sans tâches terminé pendant une semaine',
            'method' => 'apprenantSansTacheTermineeDepuis7JoursQuery',
        ],
    ];

    public function find(int $id, array $columns = ['*'])
    {
        return $this->model::withoutGlobalScope('inactif')->find($id, $columns);
    }

    public function edit(int $id)
    {
        return $this->model::withoutGlobalScope('inactif')->findOrFail($id);
    }

    private function createApprenantUser(Apprenant $apprenant): void
    {
        if ($apprenant->user_id) {
            return;
        }

        $userService = new UserService();
        $email = $apprenant->matricule
            ? strtolower(trim($apprenant->matricule)) . '@ofppt-edu.ma'
            : strtolower(trim(str_replace(' ', '-', (string) $apprenant->nom))) . '.' . strtolower(trim(str_replace(' ', '-', (string) $apprenant->prenom))) . '@ofppt-edu.ma';

        $user = $userService->model->where('email', $email)->first();

        if (!$user) {
            $userData = [
                'name' => strtoupper((string) ($apprenant->nom ?? '')) . ' ' . ucfirst((string) ($apprenant->prenom ?? '')),
                'email' => $email,
                'password' => Hash::make('12345678'),
            ];
            $user = $userService->create($userData);
            if ($user) {
                $user->assignRole(Role::APPRENANT_ROLE);
            }
        }

        if ($user) {
            $apprenant->user_id = $user->id;
            $apprenant->save();
        }
    }

    public function afterCreateRules(Apprenant $apprenant): void
    {
        $this->createApprenantUser($apprenant);
    }

    public function afterUpdateRules(Apprenant $apprenant): void
    {
        $this->createApprenantUser($apprenant);
    }

    public function initPassword(int $apprenantId)
    {
        $apprenant = $this->find($apprenantId);
        if (!$apprenant || !$apprenant->user) {
            return false;
        }
        $userService = new UserService();
        return $userService->initPassword($apprenant->user->id);
    }

    public function getApprenantsDeGroupe($apprenantId)
    {
        return Apprenant::whereHas('groupes', function ($query) use ($apprenantId) {
            $query->whereHas('apprenants', function ($q) use ($apprenantId) {
                $q->where('apprenants.id', $apprenantId);
            });
        })->get();
    }

    public function getApprenantsHasEvaluationRealisationProjetByEvaluateur($evaluateur_id)
    {
        return $this->model::whereHas('realisationProjets.affectationProjet.evaluateurs', function ($query) use ($evaluateur_id) {
            $query->where('evaluateurs.id', $evaluateur_id);
        })->get();
    }

    public function getData(string $filter, $value)
    {
        if ($filter === 'equipe_projet_id' && !empty($value)) {
            return $this->model::withScope(function () use ($value) {
                return $this->allQuery()
                    ->whereHas('equipeProjets', function ($q) use ($value) {
                        $q->where('equipe_projets.id', $value);
                    })
                    ->get();
            });
        }

        return parent::getData($filter, $value);
    }
}
