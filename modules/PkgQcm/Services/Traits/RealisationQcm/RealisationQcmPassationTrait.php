<?php

namespace Modules\PkgQcm\Services\Traits\RealisationQcm;

use Carbon\Carbon;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgQcm\Services\ReponseQcmService;

/**
 * Cycle de passation QCM (initialisation, contrôle d'état, chronomètre, sauvegarde et soumission).
 */
trait RealisationQcmPassationTrait
{
    /**
     * Réinitialise une réalisation QCM et efface les réponses ainsi que la note prototype associée.
     *
     * @return RealisationQcm|bool
     */
    public function initQcm(int $realisationQcmId)
    {
        $realisationQcm = $this->find($realisationQcmId);
        if (!$realisationQcm) {
            $this->pushServiceMessage('danger', 'Erreur', 'Réalisation QCM introuvable.');
            return false;
        }

        $reponseQcmService = app(ReponseQcmService::class);
        foreach ($realisationQcm->reponseQcms as $reponseQcm) {
            $reponseQcm->propositionReponses()->sync([]);
            $reponseQcmService->destroy($reponseQcm->id);
        }

        $dataToUpdate = [
            'date_debut' => null,
            'date_soumission' => null,
            'date_validation' => null,
            'note_obtenu' => null,
        ];

        $etatAFaireId = EtatRealisationQcm::where('reference', 'A_FAIRE')->value('id');
        if ($etatAFaireId) {
            $dataToUpdate['etat_realisation_qcm_id'] = $etatAFaireId;
        }

        RealisationQcm::withoutEvents(static function () use ($realisationQcm, $dataToUpdate): void {
            $realisationQcm->update($dataToUpdate);
        });

        $realisationQcm->refresh();
        $this->evaluerUaPrototypes($realisationQcm);

        $this->pushServiceMessage('success', 'Initialisation réussie', 'Le QCM a été réinitialisé avec succès et peut être repassé.');

        return $realisationQcm;
    }

    /**
     * Vérifie si la réalisation peut être passée par l'apprenant.
     *
     * @throws BlException
     */
    public function verifierEtatSoumission($realisationQcm): void
    {
        $etatSoumisId = EtatRealisationQcm::where('reference', 'SOUMIS')->value('id');
        $etatValideId = EtatRealisationQcm::where('reference', 'VALIDE')->value('id');

        if (
            ($etatSoumisId && $realisationQcm->etat_realisation_qcm_id == $etatSoumisId)
            || ($etatValideId && $realisationQcm->etat_realisation_qcm_id == $etatValideId)
            || !empty($realisationQcm->date_soumission)
        ) {
            throw new BlException('Ce QCM a déjà été soumis ou évalué. Vous ne pouvez pas le modifier ou le repasser.');
        }

        $etatAbsentId = EtatRealisationQcm::where('reference', 'ABSENT')->value('id');
        if ($etatAbsentId && $realisationQcm->etat_realisation_qcm_id == $etatAbsentId) {
            throw new BlException("Vous avez été marqué comme absent à ce QCM. Veuillez contacter votre formateur pour réinitialiser l'état à « À faire ».");
        }

        $etatEnPauseId = EtatRealisationQcm::where('reference', 'EN_PAUSE')->value('id');
        if ($etatEnPauseId && $realisationQcm->etat_realisation_qcm_id == $etatEnPauseId) {
            throw new BlException('Ce QCM est actuellement en pause. Veuillez contacter votre formateur pour le débloquer.');
        }
    }

    /**
     * Calcule le temps restant en secondes (ou `null` si durée illimitée).
     */
    public function calculerTempsRestant($realisationQcm): ?int
    {
        if (!$realisationQcm->qcm || !$realisationQcm->qcm->is_duree_limitee) {
            return null;
        }

        $dureeMax = (int) (($realisationQcm->qcm->duree_minutes ?? 60) * 60);
        if (empty($realisationQcm->date_debut)) {
            return $dureeMax;
        }

        $dateDebut = Carbon::parse($realisationQcm->date_debut);
        $tempsEcoule = max(0, now()->timestamp - $dateDebut->timestamp);

        return max(0, $dureeMax - $tempsEcoule);
    }

    /**
     * Démarre le chronomètre de passation sans déclencher l'Observer asynchrone.
     *
     * @throws BlException
     */
    public function demarrerQcm($realisationQcm): void
    {
        if (!empty($realisationQcm->date_debut)) {
            return;
        }

        if (!$realisationQcm->qcm || !$realisationQcm->qcm->questions()->where('is_actif', true)->exists()) {
            throw new BlException(__('Ce QCM ne contient aucune question active pour le moment.'));
        }

        $dataToUpdate = ['date_debut' => now()];
        $etatEnCoursId = EtatRealisationQcm::where('reference', 'EN_COURS')->value('id');
        if ($etatEnCoursId) {
            $dataToUpdate['etat_realisation_qcm_id'] = $etatEnCoursId;
        }

        RealisationQcm::withoutEvents(static function () use ($realisationQcm, $dataToUpdate): void {
            $realisationQcm->update($dataToUpdate);
        });
    }

    /**
     * Clôture et soumet le QCM en déclenchant la correction et la propagation asynchrone.
     */
    public function soumettreQcm($realisationQcm): void
    {
        $dataToUpdate = ['date_soumission' => now()];
        $etatSoumisId = EtatRealisationQcm::where('reference', 'SOUMIS')->value('id');
        if ($etatSoumisId) {
            $dataToUpdate['etat_realisation_qcm_id'] = $etatSoumisId;
        }

        $this->update($realisationQcm->id, $dataToUpdate);
    }

    /**
     * Enregistre les réponses incrémentales de l'apprenant.
     *
     * @param array<int|string, mixed> $reponses
     */
    public function sauvegarderReponses($realisationQcm, array $reponses): void
    {
        $reponseQcmService = app(ReponseQcmService::class);

        foreach ($reponses as $questionId => $propositionIds) {
            $reponseExistante = $realisationQcm->reponseQcms()->where('question_id', $questionId)->first();
            $propositionIdsArray = is_array($propositionIds) ? $propositionIds : [$propositionIds];

            if ($reponseExistante) {
                $reponseQcmService->update($reponseExistante->id, [
                    'date_reponse' => now(),
                    'propositionReponses' => $propositionIdsArray,
                ]);
            } else {
                $reponseQcmService->create([
                    'realisation_qcm_id' => $realisationQcm->id,
                    'question_id' => $questionId,
                    'date_reponse' => now(),
                    'propositionReponses' => $propositionIdsArray,
                ]);
            }
        }
    }
}
