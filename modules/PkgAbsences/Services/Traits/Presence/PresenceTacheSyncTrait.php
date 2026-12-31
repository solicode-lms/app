<?php

namespace Modules\PkgAbsences\Services\Traits\Presence;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Trait dédié à la synchronisation bidirectionnelle entre l'état Absent d'une présence
 * et les tâches de réalisation configurées dans PresenceService.
 */
trait PresenceTacheSyncTrait
{
    /**
     * Mémorise si la présence était déjà absente avant sa mise à jour.
     *
     * @var array<int, bool>
     */
    protected array $pendingEstAbsentBeforeUpdate = [];

    protected function capturerEtatPresenceAvantUpdate($id): void
    {
        $presenceId = (int) $id;
        if ($presenceId <= 0) {
            return;
        }

        $raw = $this->model->newQuery()
            ->whereKey($presenceId)
            ->value('est_present');

        $this->pendingEstAbsentBeforeUpdate[$presenceId] = ($raw !== null && (bool) $raw === false);
    }

    protected function consommerEtatAbsentAvantUpdate($id): bool
    {
        $presenceId = (int) $id;
        $wasAbsent = (bool) ($this->pendingEstAbsentBeforeUpdate[$presenceId] ?? false);
        unset($this->pendingEstAbsentBeforeUpdate[$presenceId]);

        return $wasAbsent;
    }

    protected function synchroniserTachesApresChangementPresence(Presence $presence, bool $wasAbsent): void
    {
        if (!Schema::hasTable('presence_tache_absences')) {
            return;
        }

        $presence->loadMissing('seanceFormation.seancePlanning.emploiTemps');
        $formateurId = (int) ($presence->seanceFormation?->seancePlanning?->emploiTemps?->formateur_id ?? 0);
        if ($formateurId <= 0 || !$presence->apprenant_id) {
            return;
        }

        // Passage à ABSENT : bascule uniquement les tâches dont le workflow est configuré dans PresenceService
        if (!$wasAbsent && $presence->est_present === false) {
            $workflowCodes = method_exists($this, 'getWorkflowCodesTachesABasculerSurAbsence')
                ? $this->getWorkflowCodesTachesABasculerSurAbsence()
                : [WorkflowTacheEnum::IN_PROGRESS->value];

            $snapshots = app(RealisationTacheService::class)->marquerTachesEnCoursAbsentesPourApprenantEtFormateur(
                (int) $presence->apprenant_id,
                $formateurId,
                $workflowCodes,
                Auth::id()
            );

            foreach ($snapshots as $snapshot) {
                PresenceTacheAbsence::firstOrCreate(
                    [
                        'presence_id' => $presence->id,
                        'realisation_tache_id' => $snapshot['realisation_tache_id'],
                    ],
                    [
                        'ancien_etat_realisation_tache_id' => $snapshot['ancien_etat_realisation_tache_id'],
                    ]
                );
            }

            $presence->loadMissing('apprenant:id,user_id');
            $apprenantUserId = $presence->apprenant?->user_id;
            if ($apprenantUserId) {
                $seanceLabel = (string) ($presence->seanceFormation?->seancePlanning?->code_seance ?? __('Séance du jour'));
                $countTaches = count($snapshots);
                $msg = $countTaches > 0
                    ? __(':count tâche(s) en cours passée(s) à l’état Absent suite à votre absence (:seance).', [
                        'count' => $countTaches,
                        'seance' => $seanceLabel,
                    ])
                    : __('Une absence a été enregistrée pour votre séance (:seance).', ['seance' => $seanceLabel]);

                app(NotificationService::class)->notifyLearnerSafe(
                    (int) $apprenantUserId,
                    __('Absence enregistrée : :seance', ['seance' => $seanceLabel]),
                    $msg,
                    [
                        'lien' => Route::has('realisationTaches.index')
                            ? route('realisationTaches.index')
                            : '/admin/PkgRealisationTache/realisationTaches',
                        'presence' => (int) $presence->id,
                    ],
                    NotificationType::ABSENCE_SIGNALEE->value,
                    NotificationService::PRIORITY_HIGH,
                    true,
                    "absence_presence:{$presence->id}"
                );
            }

            return;
        }

        // Sortie d'ABSENT (correction vers Présent ou réinitialisation) : restaure uniquement les tâches tracées
        if ($wasAbsent && $presence->est_present !== false) {
            $traces = PresenceTacheAbsence::query()
                ->where('presence_id', $presence->id)
                ->get(['realisation_tache_id', 'ancien_etat_realisation_tache_id']);

            if ($traces->isNotEmpty()) {
                app(RealisationTacheService::class)->restaurerTachesDepuisAbsence(
                    $traces->map(fn ($trace) => [
                        'realisation_tache_id' => (int) $trace->realisation_tache_id,
                        'ancien_etat_realisation_tache_id' => (int) $trace->ancien_etat_realisation_tache_id,
                    ])->all(),
                    Auth::id()
                );

                PresenceTacheAbsence::query()
                    ->where('presence_id', $presence->id)
                    ->delete();
            }
        }
    }
}

