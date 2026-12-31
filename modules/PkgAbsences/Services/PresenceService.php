<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\Base\BasePresenceService;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceActionsTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceFilterTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceStateTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceTacheSyncTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceWidgetStatsTrait;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;

/**
 * Service de gestion des présences et absences — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class PresenceService extends BasePresenceService
{
    use PresenceActionsTrait;
    use PresenceStateTrait;
    use PresenceFilterTrait;
    use PresenceTacheSyncTrait;
    use PresenceWidgetStatsTrait;

    protected ?int $tableRefreshInterval = 3000;

    /**
     * Codes WorkflowTache des tâches à basculer vers ABSENT lorsqu'un apprenant est marqué absent.
     *
     * @var string[]
     */
    protected array $workflowCodesTachesABasculerSurAbsence = [WorkflowTacheEnum::IN_PROGRESS->value];

    protected array $index_with_relations = [
        'apprenant',
        'seanceFormation.seancePlanning.groupe',
        'seanceFormation.seancePlanning.emploiTemps.formateur',
    ];

    protected array $filterableFieldNames = [
        'seance_formation_id',
        'apprenant_id',
        'date_debut',
        'date_fin',
        'seanceFormation.seancePlanning.code_seance',
        'seanceFormation.seancePlanning.groupe_id',
        'seanceFormation.seancePlanning.emploiTemps.formateur_id',
        'statut_calcule',
    ];

    public function getWorkflowCodesTachesABasculerSurAbsence(): array
    {
        return $this->workflowCodesTachesABasculerSurAbsence;
    }

    public function setWorkflowCodesTachesABasculerSurAbsence(array $codes): self
    {
        $this->workflowCodesTachesABasculerSurAbsence = array_values($codes);

        return $this;
    }

    public function afterCreateRules(Presence $presence): void
    {
        $this->synchroniserTachesApresChangementPresence($presence, false);
    }

    public function beforeUpdateRules(array &$data, $id): void
    {
        $this->capturerEtatPresenceAvantUpdate($id);
    }

    public function afterUpdateRules(Presence $presence, $id): void
    {
        $wasAbsent = $this->consommerEtatAbsentAvantUpdate($id);
        $this->synchroniserTachesApresChangementPresence($presence, $wasAbsent);
    }

    /**
     * Trie par défaut par nom d'apprenant (nom, prénom croissants) puis par date de séance décroissante.
     */
    public function defaultSort($query)
    {
        return $query
            ->orderBy(
                Apprenant::withoutGlobalScopes()
                    ->select('nom')
                    ->whereColumn('apprenants.id', 'presences.apprenant_id')
                    ->limit(1),
                'asc'
            )
            ->orderBy(
                Apprenant::withoutGlobalScopes()
                    ->select('prenom')
                    ->whereColumn('apprenants.id', 'presences.apprenant_id')
                    ->limit(1),
                'asc'
            )
            ->orderBy(
                SeanceFormation::select('date_seance')
                    ->whereColumn('seance_formations.id', 'presences.seance_formation_id')
                    ->limit(1),
                'desc'
            )
            ->orderBy('presences.id', 'desc');
    }

    /**
     * Sérialise la séance, l'apprenant, les 4 états calculés et les droits d'appel rapide pour ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'apprenant',
            'seanceFormation.seancePlanning.groupe',
            'seanceFormation.seancePlanning.emploiTemps.formateur',
        ]);

        $data = parent::serializeItem($item);
        $data['est_present'] = $item->est_present === null ? null : (bool) $item->est_present;

        $statut = $this->getStatut($item);
        $sf = $item->seanceFormation;
        $planning = $sf?->seancePlanning;
        $groupe = $planning?->groupe;
        $formateur = $planning?->emploiTemps?->formateur;

        $user = Auth::user();
        $peutFaireAppelRole = (bool) ($user && $user->hasAnyRole([
            'root',
            Role::RESPONSABLE_FORMATION_ROLE,
            Role::FORMATEUR_ROLE,
        ]));
        $estCloturee = (bool) ($sf?->est_cloturee ?? false);

        return array_merge($data, [
            'apprenant_label' => $item->apprenant ? (string) $item->apprenant : ('Apprenant #' . ($item->apprenant_id ?? '')),
            'confirme_apprenant_heure' => $item->confirme_apprenant_at
                ? Carbon::parse($item->confirme_apprenant_at)->format('H:i')
                : null,
            'code_seance' => $planning?->code_seance ?? '—',
            'date_seance_label' => $sf?->date_seance
                ? Carbon::parse($sf->date_seance)->format('d/m/Y')
                : '—',
            'groupe_label' => $groupe ? ($groupe->code ?? $groupe->nom) : null,
            'formateur_label' => $formateur ? (string) $formateur : null,
            'est_cloturee' => $estCloturee,
            'statut' => $statut,
            'activite_tache' => $item->getAttribute('activite_tache'),
            'peut_faire_appel' => $peutFaireAppelRole && !$estCloturee,
            'changer_statut_url' => Route::has('presences.changerStatut')
                ? route('presences.changerStatut', ['id' => $item->id])
                : null,
        ]);
    }

    /**
     * Inclut la date de mise à jour des séances dans le hash pour refléter une clôture/réouverture en polling.
     */
    public function getRefreshVersionHash(array $params = []): ?string
    {
        $base = parent::getRefreshVersionHash($params);
        if ($base === null) {
            return null;
        }

        try {
            $sfUpdated = (string) (SeanceFormation::query()->max('updated_at') ?? '');

            return md5($base . '|' . $sfUpdated);
        } catch (\Throwable) {
            return $base;
        }
    }
}
