<?php

namespace Modules\PkgCreationProjet\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\Base\BaseEquipeProjetService;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Classe EquipeProjetService pour gérer la persistance de l'entité EquipeProjet.
 */
class EquipeProjetService extends BaseEquipeProjetService
{
    /**
     * Réalisations de tâches en état TODO à supprimer après mise à jour, indexées par ID d'équipe.
     *
     * @var array<int|string, array<RealisationTache>>
     */
    protected array $realisationsASupprimerParEquipe = [];

    /**
     * Retourne les apprenants actifs filtrés par le groupe associé au projet si défini.
     *
     * @return \Illuminate\Support\Collection<int, \Modules\PkgApprenants\Models\Apprenant>
     */
    public function getApprenantsForProjet(?int $projetId = null)
    {
        $apprenants = app(ApprenantService::class)->all();

        if ($projetId) {
            $groupeId = Projet::where('id', $projetId)->value('groupe_id');
            if ($groupeId) {
                $apprenants = $apprenants->filter(static function ($apprenant) use ($groupeId) {
                    return $apprenant->groupes->where('id', $groupeId)->isNotEmpty();
                })->values();
            }
        }

        return $apprenants;
    }

    /**
     * Enrichit les données relationnelles en contexte V1 parent (ex: `projet._edit`) sans ViewState métier.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function prepareDataForIndexView(array $params = []): array
    {
        $result = parent::prepareDataForIndexView($params);
        $scope = $result['equipeProjet_compact_value']['equipeProjet_scope'] ?? [];
        $projetId = isset($scope['projet_id']) && $scope['projet_id'] !== '' ? (int) $scope['projet_id'] : null;

        $result['equipeProjet_compact_value']['equipeProjet_relationData']['sysColors'] =
            app(SysColorService::class)->all();
        $result['equipeProjet_compact_value']['equipeProjet_relationData']['apprenants'] =
            $this->getApprenantsForProjet($projetId);

        return $result;
    }

    /**
     * Règle exécutée avant la mise à jour d'une EquipeProjet.
     * Vérifie que le retrait éventuel d'apprenants est autorisé :
     * seules les réalisations en état 'TODO' peuvent être supprimées.
     *
     * @param array<string, mixed> $data
     * @param int|string $id
     * @throws BlException
     */
    public function beforeUpdateRules(array &$data, $id): void
    {
        if (array_key_exists('apprenants', $data)) {
            $equipe = $this->find($id);
            if ($equipe) {
                $anciensIds = $equipe->apprenants()->pluck('apprenants.id')->map(static fn ($v) => (int) $v)->toArray();
                $nouveauxIds = array_map('intval', (array) ($data['apprenants'] ?? []));
                $apprenantsRetiresIds = array_values(array_diff($anciensIds, $nouveauxIds));

                if (!empty($apprenantsRetiresIds)) {
                    $tacheIds = $equipe->taches()->pluck('id')->toArray();

                    if (!empty($tacheIds)) {
                        $realisationsASupprimer = [];
                        $erreursBloquantes = [];

                        foreach ($apprenantsRetiresIds as $apprenantId) {
                            $realisations = RealisationTache::whereIn('tache_id', $tacheIds)
                                ->whereHas('realisationProjet', static function ($q) use ($apprenantId, $equipe) {
                                    $q->where('apprenant_id', $apprenantId)
                                        ->whereHas('affectationProjet', static function ($ap) use ($equipe) {
                                            $ap->where('projet_id', $equipe->projet_id);
                                        });
                                })
                                ->with(['etatRealisationTache.workflowTache', 'tache', 'realisationProjet.apprenant'])
                                ->get();

                            if ($realisations->isEmpty()) {
                                continue;
                            }

                            $nonTodoRealisations = $realisations->filter(static function ($rt) {
                                return $rt->etatRealisationTache?->workflowTache?->code !== 'TODO';
                            });

                            if ($nonTodoRealisations->isNotEmpty()) {
                                $apprenant = $realisations->first()->realisationProjet?->apprenant;
                                $nomApprenant = $apprenant ? "{$apprenant->nom} {$apprenant->prenom}" : "l'apprenant #{$apprenantId}";
                                $detailsTaches = $nonTodoRealisations->map(static function ($rt) {
                                    $etatNom = $rt->etatRealisationTache?->nom ?? 'Non défini';
                                    return "« {$rt->tache->titre} » (état : {$etatNom})";
                                })->implode(', ');

                                $erreursBloquantes[] = "{$nomApprenant} : {$detailsTaches}";
                            }

                            foreach ($realisations as $rt) {
                                $realisationsASupprimer[] = $rt;
                            }
                        }

                        if (!empty($erreursBloquantes)) {
                            $detailsMsg = implode(' ; ', $erreursBloquantes);
                            throw new BlException(
                                "Impossible d'enregistrer : vous ne pouvez pas retirer d'apprenant ayant des réalisations de tâches qui ne sont pas à l'état « À faire » (TODO).</br>" .
                                "Tâches concernées : {$detailsMsg}.</br>" .
                                "Veuillez d'abord remettre l'état de ces réalisations de tâches à « À faire » (TODO) avant de pouvoir retirer l'apprenant de l'équipe."
                            );
                        }

                        if (!empty($realisationsASupprimer)) {
                            $this->realisationsASupprimerParEquipe[$id] = $realisationsASupprimer;
                        }
                    }
                }
            }
        }
    }

    /**
     * Hook exécuté après la création d'une EquipeProjet.
     */
    public function afterCreateRules($item): void
    {
        if ($item instanceof EquipeProjet) {
            $this->affecterTachesEquipeAuxApprenants($item);
        }
    }

    /**
     * Hook exécuté après la mise à jour d'une EquipeProjet.
     *
     * @param EquipeProjet $item
     * @param int|string|null $id
     */
    public function afterUpdateRules($item, $id = null): void
    {
        $equipeId = $id ?? $item->id;

        if (!empty($this->realisationsASupprimerParEquipe[$equipeId])) {
            $realisationTacheService = app(RealisationTacheService::class);
            foreach ($this->realisationsASupprimerParEquipe[$equipeId] as $rt) {
                $realisationTacheService->destroy($rt->id);
            }
            unset($this->realisationsASupprimerParEquipe[$equipeId]);
        }

        if ($item instanceof EquipeProjet) {
            $this->affecterTachesEquipeAuxApprenants($item);
        }
    }

    /**
     * Affecte automatiquement les tâches spécifiques de l'équipe aux apprenants membres.
     */
    public function affecterTachesEquipeAuxApprenants(EquipeProjet $equipeProjet): void
    {
        $equipeProjet->loadMissing(['taches', 'apprenants.user', 'projet']);

        $taches = $equipeProjet->taches;
        if ($taches->isEmpty()) {
            return;
        }

        $apprenants = $equipeProjet->apprenants;
        if ($apprenants->isEmpty()) {
            return;
        }

        $projetId = $equipeProjet->projet_id;
        $formateurId = $equipeProjet->projet?->formateur_id;

        $realisationTacheService = app(RealisationTacheService::class);
        $etatService = app(EtatRealisationTacheService::class);
        $notificationService = app(NotificationService::class);

        $etatInitial = $formateurId
            ? $etatService->getDefaultEtatByFormateurId($formateurId)
            : null;

        foreach ($apprenants as $apprenant) {
            $realisationProjet = RealisationProjet::where('apprenant_id', $apprenant->id)
                ->whereHas('affectationProjet', static function ($q) use ($projetId) {
                    $q->where('projet_id', $projetId);
                })
                ->first();

            if (!$realisationProjet) {
                continue;
            }

            foreach ($taches as $tache) {
                $realisationTache = $realisationTacheService->initialiserRealisationTache($tache, $realisationProjet, $etatInitial);

                if ($realisationTache) {
                    $userApprenantId = $apprenant->user_id;
                    if ($userApprenantId) {
                        $notificationService->sendNotificationToReadData(
                            'realisationTache',
                            $realisationTache->id,
                            $userApprenantId,
                            "Nouvelle tâche d'équipe attribuée : {$tache->titre}",
                            "Vous avez une nouvelle tâche à réaliser pour l'équipe {$equipeProjet->nom} : {$tache->titre}",
                            NotificationType::NOUVELLE_TACHE->value
                        );
                    }
                }
            }
        }
    }
}
