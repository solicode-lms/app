<?php

namespace Modules\PkgApprenants\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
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

    /**
     * Crée un apprenant ou rattache un apprenant existant (même matricule, Option A)
     * aux nouveaux groupes sans écraser ses groupes des années précédentes.
     */
    public function create(array $data)
    {
        $matricule = trim((string) ($data['matricule'] ?? ''));

        if ($matricule !== '') {
            $existing = ActiveAnneeFormationService::withoutSystemContextScope(
                fn () => $this->model::withoutGlobalScope('inactif')
                    ->where('matricule', $matricule)
                    ->first()
            );

            if ($existing instanceof Apprenant) {
                return ActiveAnneeFormationService::withoutSystemContextScope(function () use ($existing, $data): Apprenant {
                    $groupeIds = $this->extractIdsFromPayload($data['groupes'] ?? []);
                    $excluded = ['id', 'user_id', 'matricule', 'reference'];
                    $updateData = [];

                    foreach ($this->model->getFillable() as $field) {
                        if (in_array($field, $excluded, true) || !array_key_exists($field, $data)) {
                            continue;
                        }

                        $value = $data[$field];
                        if ($value !== null && $value !== '') {
                            $updateData[$field] = $value;
                        }
                    }

                    $updated = !empty($updateData)
                        ? parent::update($existing->id, $updateData)
                        : $existing;

                    if (!empty($groupeIds)) {
                        $updated->groupes()->syncWithoutDetaching($groupeIds);
                    }

                    $updated->wasRecentlyCreated = false;

                    return $updated->load('groupes');
                });
            }
        }

        return parent::create($data);
    }

    /**
     * Retourne les apprenants existants (hors année active) éligibles à une réinscription.
     */
    public function getReinscriptionCandidates(string $search = '', ?int $groupeId = null, int $limit = 50): Collection
    {
        $activeAnneeId = ActiveAnneeFormationService::resolveActiveId();

        return ActiveAnneeFormationService::withoutSystemContextScope(function () use ($search, $groupeId, $limit, $activeAnneeId): Collection {
            $query = $this->model::withoutGlobalScope('inactif')
                ->with(['groupes.anneeFormation']);

            if ($activeAnneeId !== null) {
                $query->whereDoesntHave('groupes', function ($g) use ($activeAnneeId): void {
                    $g->where('groupes.annee_formation_id', $activeAnneeId);
                });
            } elseif ($groupeId !== null && $groupeId > 0) {
                $query->whereDoesntHave('groupes', function ($g) use ($groupeId): void {
                    $g->where('groupes.id', $groupeId);
                });
            }

            $trimmed = trim($search);
            if ($trimmed !== '') {
                $term = '%' . $trimmed . '%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('nom', 'like', $term)
                        ->orWhere('prenom', 'like', $term)
                        ->orWhere('matricule', 'like', $term);
                });
            }

            return $query
                ->orderBy('nom')
                ->orderBy('prenom')
                ->limit(max(1, min(100, $limit)))
                ->get();
        });
    }

    /**
     * Inscrit (rattache sans détacher les anciens groupes) des apprenants existants
     * dans un groupe de l'année de formation active.
     *
     * @param array<int, int|string> $apprenantIds
     */
    public function reinscrireExistants(int $groupeId, array $apprenantIds, bool $reactiver = true): int
    {
        $activeAnneeId = ActiveAnneeFormationService::resolveActiveId();
        $groupeQuery = Groupe::query()->whereKey($groupeId);
        if ($activeAnneeId !== null) {
            $groupeQuery->where('annee_formation_id', $activeAnneeId);
        }

        $groupe = $groupeQuery->first();
        if (!$groupe) {
            throw new BlException(__('Le groupe sélectionné n’appartient pas à l’année de formation active.'));
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $apprenantIds), fn ($id) => $id > 0)));
        if (empty($ids)) {
            return 0;
        }

        return ActiveAnneeFormationService::withoutSystemContextScope(function () use ($ids, $groupe, $reactiver): int {
            return DB::transaction(function () use ($ids, $groupe, $reactiver): int {
                $apprenants = $this->model::withoutGlobalScope('inactif')
                    ->whereIn('id', $ids)
                    ->get();

                $count = 0;
                foreach ($apprenants as $apprenant) {
                    $apprenant->groupes()->syncWithoutDetaching([$groupe->id]);

                    if ($reactiver && !$apprenant->actif) {
                        $apprenant->actif = true;
                        $apprenant->save();
                    }

                    $this->createApprenantUser($apprenant);
                    $count++;
                }

                return $count;
            });
        });
    }

    /**
     * @return array<int, int>
     */
    protected function extractIdsFromPayload(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw), fn ($id) => $id > 0)));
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
