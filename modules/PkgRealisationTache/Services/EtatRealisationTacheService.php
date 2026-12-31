<?php


namespace Modules\PkgRealisationTache\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\Base\BaseEtatRealisationTacheService;

/**
 * Classe EtatRealisationTacheService pour gérer la persistance de l'entité EtatRealisationTache.
 */
class EtatRealisationTacheService extends BaseEtatRealisationTacheService
{

    protected array $index_with_relations = ['sysColor', 'workflowTache', 'formateur'];

    // ✅ Définir ici la whitelist des états autorisés pour un apprenant
    protected function getWorkflowTacheAutorisesApprenant(): array
    {
        return WorkflowTacheEnum::apprenantSelectableValues();
    }

    /**
     * Override de all() avec filtrage selon le rôle
     */
    public function getAllForSelect($etatRealisationTache): Collection
    {
        $currentEnum = $etatRealisationTache?->resolveWorkflowEnum();
        $restricted = WorkflowTacheEnum::apprenantAllowedTransitionsFrom($currentEnum);
        if ($restricted !== null) {
            $allowedCodes = $restricted;
        } else {
            $allowedCodes = $this->getWorkflowTacheAutorisesApprenant();
            if ($etatRealisationTache) {
                $currentCode = $etatRealisationTache->resolveWorkflowCode();
                if ($currentCode !== null) {
                    $allowedCodes[] = $currentCode;
                }
            }
        }

        $allowedCodes = array_values(array_unique($allowedCodes));
        $hasWorkflowCode = \Modules\PkgRealisationTache\Models\EtatRealisationTache::hasWorkflowCodeColumn();

        return $this->model->withScope(function () use ($allowedCodes, $hasWorkflowCode) {

            $query = $this->newQuery();
            // Si rôle Apprenant → appliquer le filtre sur WorkflowTacheEnum
            if (Auth::check() && Auth::user()->hasRole(Role::APPRENANT_ROLE)) {
                $query->where(function ($outer) use ($allowedCodes, $hasWorkflowCode) {
                    if ($hasWorkflowCode) {
                        $outer->whereIn('workflow_code', $allowedCodes)
                            ->orWhere(function ($fallback) use ($allowedCodes) {
                                $fallback->whereNull('workflow_code')
                                    ->whereHas('workflowTache', function ($q) use ($allowedCodes) {
                                        $q->whereIn('code', $allowedCodes);
                                    });
                            });
                    } else {
                        $outer->whereHas('workflowTache', function ($q) use ($allowedCodes) {
                            $q->whereIn('code', $allowedCodes);
                        });
                    }
                });
            }
            $query->orderBy('ordre');
            return $query->get();
        });
    }

    /**
     * Récupérer les états de réalisation des tâches associés à un formateur donné.
     *
     * @param int $formateurId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEtatRealisationTacheByFormateurId(int $formateurId)
    {
        return $this->model->where('formateur_id', $formateurId)->get();
    }


    /**
     * Récupérer les états de réalisation des tâches des formateurs encadrant un apprenant donné.
     *
     * @param int $apprenantId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEtatRealisationTacheByFormateurDApprenantId(int $apprenantId)
    {
        return $this->model->whereHas('formateur', function ($query) use ($apprenantId) {
            $query->whereHas('groupes', function ($q) use ($apprenantId) {
                $q->whereHas('apprenants', function ($a) use ($apprenantId) {
                    $a->where('apprenants.id', $apprenantId);
                });
            });
        })->get();
    }

    /**
     * Récupère l'état par défaut  TODO
     * S'il n'existe pas, les états sont créés à partir des workflows.
     *
     * @param int $formateurId
     * @return \Modules\PkgRealisationTache\Models\EtatRealisationTache|null
     */
    public function getDefaultEtatByFormateurId(int $formateurId)
    {
        // 1. On cherche directement l'état "TODO"
        $etatTodo = $this->model
            ->where('formateur_id', $formateurId)
            ->whereHas('workflowTache', function ($q) {
                $q->where('code', WorkflowTacheEnum::TODO->value);
            })
            ->first();

        // 2. Si non trouvé, on crée les états par défaut pour ce formateur
        if (!$etatTodo) {
            $this->createDefaultEtatsFromWorkflow($formateurId);

            // 3. On relance la recherche du TODO
            $etatTodo = $this->model
                ->where('formateur_id', $formateurId)
                ->whereHas('workflowTache', function ($q) {
                    $q->where('code', WorkflowTacheEnum::TODO->value);
                })
                ->first();
        }

        return $etatTodo;
    }

    /**
     * Récupère l'état de réalisation correspondant au workflow 'DONE' pour un formateur donné.
     * Si les états n'existent pas encore, ils sont créés.
     *
     * @param int $formateurId
     * @return EtatRealisationTache|null
     */
    public function getDoneEtatByFormateurId(int $formateurId)
    {
        // 1. Recherche directe de l'état "DONE"
        $etatDone = $this->model
            ->where('formateur_id', $formateurId)
            ->whereHas('workflowTache', function ($q) {
                $q->where('code', WorkflowTacheEnum::APPROVED->value);
            })
            ->first();

        // 2. Si non trouvé, on initialise les états (cas rare mais possible)
        if (!$etatDone) {
            // Vérifier si des états existent déjà pour éviter doublons inutiles
            $count = $this->model->where('formateur_id', $formateurId)->count();
            if ($count === 0) {
                $this->createDefaultEtatsFromWorkflow($formateurId);
            }

            // 3. Relance de la recherche
            $etatDone = $this->model
                ->where('formateur_id', $formateurId)
                ->whereHas('workflowTache', function ($q) {
                    $q->where('code', WorkflowTacheEnum::APPROVED->value);
                })
                ->first();
        }

        return $etatDone;
    }


    /**
     * Crée les états de réalisation par défaut à partir des workflows pour un formateur donné.
     *
     * @param int $formateurId
     * @return void
     */
    protected function createDefaultEtatsFromWorkflow(int $formateurId): void
    {
        DB::transaction(function () use ($formateurId) {
            $workflows = WorkflowTache::orderBy('ordre', 'asc')->get();

            foreach ($workflows as $workflow) {
                $this->create([
                    'nom' => $workflow->titre,
                    'ordre' => $workflow->ordre,
                    'description' => $workflow->description,
                    'formateur_id' => $formateurId,
                    'workflow_tache_id' => $workflow->id,
                    'sys_color_id' => $workflow?->sys_color_id,
                    'is_editable_only_by_formateur' => $workflow->is_editable_only_by_formateur
                ]);
            }
        });
    }


    /**
     * Récupère un état par formateur et code workflow.
     * Crée les états du formateur si aucun n'existe.
     * Ne crée pas le WorkflowTache : il doit exister.
     *
     * @param int $formateurId
     * @param string $workflowCode
     * @return \Modules\PkgRealisationTache\Models\EtatRealisationTache|null
     */
    public function findByFormateurIdAndWorkflowCode(int $formateurId, string $workflowCode)
    {
        // 1. Trouver le workflow existant
        $workflow = WorkflowTache::where('code', $workflowCode)->first();

        if (!$workflow) {
            return null; // ou throw new \Exception("Workflow introuvable")
        }

        // 2. Vérifier si le formateur a déjà des états
        $etatCount = $this->model->where('formateur_id', $formateurId)->count();

        if ($etatCount === 0) {
            $this->createDefaultEtatsFromWorkflow($formateurId);
        }

        // 3. Renvoyer l’état associé à ce workflow
        return $this->model
            ->where('formateur_id', $formateurId)
            ->where('workflow_tache_id', $workflow->id)
            ->first();
    }

    /**
     * Retourne les statistiques de synthèse d'EtatRealisationTache dans le périmètre OwnedByUser.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $countsByWorkflow = $this->applyOwnershipScope($this->model->newQuery())
            ->withoutGlobalScope('ordre')
            ->reorder()
            ->select('workflow_tache_id', DB::raw('COUNT(*) as aggregate'))
            ->whereNotNull('workflow_tache_id')
            ->groupBy('workflow_tache_id')
            ->pluck('aggregate', 'workflow_tache_id');

        if ($countsByWorkflow->isEmpty()) {
            return $stats;
        }

        $workflows = WorkflowTache::query()
            ->whereIn('id', $countsByWorkflow->keys())
            ->orderBy('ordre')
            ->get(['id', 'code']);

        foreach ($workflows as $workflow) {
            $stats[] = [
                'icon' => 'fas fa-tasks',
                'label' => $workflow->code,
                'code' => 'workflow_' . $workflow->id,
                'value' => (int) ($countsByWorkflow[$workflow->id] ?? 0),
                'filterField' => 'workflow_tache_id',
                'filterValue' => (string) $workflow->id,
            ];
        }

        return $stats;
    }

    /**
     * Vérifie si l'état correspond à une phase finale (validée ou non validée).
     * 
     * @param \Modules\PkgRealisationTache\Models\EtatRealisationTache|null $etat
     * @return bool
     */
    public function isEtatFinal($etat): bool
    {
        $enum = $etat?->resolveWorkflowEnum();
        if (!$enum) {
            return false;
        }

        return $enum->isFinal();
    }



}
