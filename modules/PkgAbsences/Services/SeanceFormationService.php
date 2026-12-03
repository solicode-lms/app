<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\Base\BaseSeanceFormationService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Classe SeanceFormationService pour gérer les séances de formation et la génération automatique des présences.
 */
class SeanceFormationService extends BaseSeanceFormationService
{
    protected array $index_with_relations = ['seancePlanning.groupe', 'seancePlanning.emploiTemps.formateur'];

    /**
     * Pré-remplit la date du jour et l'état non clôturé dans les formulaires dynamiques.
     */
    public function dataCalcul($data)
    {
        $seanceFormation = parent::dataCalcul($data);

        if (empty($seanceFormation->id)) {
            if (empty($seanceFormation->date_seance)) {
                $seanceFormation->date_seance = Carbon::now()->toDateString();
            }
            if ($seanceFormation->est_cloturee === null) {
                $seanceFormation->est_cloturee = false;
            }
        }

        return $seanceFormation;
    }

    /**
     * Résout ou crée automatiquement la SeancePlanning (et l'EmploiTemp si absent)
     * lorsqu'une SeanceFormation est créée manuellement, puis empêche les doublons.
     *
     * @throws BlException
     */
    public function beforeCreateRules(array &$data): void
    {
        $dateSeance = !empty($data['date_seance'])
            ? Carbon::parse($data['date_seance'])->startOfDay()
            : Carbon::now()->startOfDay();
        $data['date_seance'] = $dateSeance->toDateString();

        if (empty($data['seance_planning_id'])) {
            $groupeId = $data['groupe_id'] ?? null;
            $seanceService = app(SeanceService::class);
            $codeSeance = $data['code_seance'] ?? $seanceService->getLastOrCurrentSeance()['id'];
            $formateurId = $data['formateur_id'] ?? session('formateur_id') ?? Auth::user()?->formateur?->id;

            if (empty($groupeId) || empty($formateurId)) {
                throw new BlException(__("Le groupe et le formateur sont obligatoires pour créer automatiquement la séance planning."));
            }

            $codesValides = array_column($seanceService->getSeances(), 'id');
            if (!in_array($codeSeance, $codesValides, true)) {
                throw new BlException(__("Code de séance invalide : {$codeSeance}."));
            }

            $emploiTemp = app(EmploiTempService::class)
                ->ensureEmploiTempPourFormateurEtDate((int) $formateurId, $dateSeance);

            $planning = app(SeancePlanningService::class)->findOrCreatePlanning(
                $emploiTemp->id,
                (int) $groupeId,
                $dateSeance->dayOfWeekIso,
                $codeSeance,
                true
            );

            $data['seance_planning_id'] = $planning->id;
        }

        $dejaExistante = $this->allQuery()
            ->where('seance_planning_id', $data['seance_planning_id'])
            ->whereDate('date_seance', $data['date_seance'])
            ->exists();

        if ($dejaExistante) {
            throw new BlException(__("Une séance de formation existe déjà pour ce créneau à cette date."));
        }

        if (!array_key_exists('est_cloturee', $data)) {
            $data['est_cloturee'] = false;
        }
    }

    /**
     * Confirme la séance planning associée et initialise automatiquement les lignes de présence.
     */
    public function afterCreateRules(SeanceFormation $seanceFormation): void
    {
        $planningService = app(SeancePlanningService::class);
        $planning = $planningService->find((int) $seanceFormation->seance_planning_id);

        if ($planning && !$planning->est_confirmee) {
            $planningService->update($planning, ['est_confirmee' => true]);
        }

        app(PresenceService::class)->initialiserPresencesPourSeance($seanceFormation);
    }

    /**
     * Clôture la séance de formation et marque les apprenants non confirmés comme absents.
     *
     * @throws BlException
     */
    public function cloturerSeance(int $seanceFormationId): SeanceFormation
    {
        $seanceFormation = $this->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        if (!$seanceFormation->est_cloturee) {
            $this->update($seanceFormation, ['est_cloturee' => true]);
            $seanceFormation->refresh();
        }

        app(PresenceService::class)->marquerNonConfirmesAbsents($seanceFormation->id);

        return $seanceFormation;
    }
}
