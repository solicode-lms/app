<?php

namespace Modules\PkgQcm\Services\Traits\RealisationQcm;

use Carbon\Carbon;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgApprentissage\Models\RealisationUaPrototype;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgRealisationProjets\Models\RealisationProjet;

/**
 * Calcul de note globale, correction par UA et propagation vers `RealisationUaPrototype`.
 */
trait RealisationQcmScoringTrait
{
    /**
     * Met à jour les notes des `RealisationUaPrototype` rattachés au projet du QCM.
     */
    public function evaluerUaPrototypes($item, $jobManager = null): void
    {
        $affectationQcmProjet = $item->affectationQcmProjet;
        if (!$affectationQcmProjet || !$affectationQcmProjet->affectationProjet) {
            return;
        }

        $realisationProjet = RealisationProjet::where('affectation_projet_id', $affectationQcmProjet->affectation_projet_id)
            ->where('apprenant_id', $item->apprenant_id)
            ->first();

        if (!$realisationProjet) {
            return;
        }

        $realisationTachesIds = $realisationProjet->realisationTaches()->pluck('id');
        if ($realisationTachesIds->isEmpty()) {
            return;
        }

        $realisationUaPrototypes = RealisationUaPrototype::whereIn('realisation_tache_id', $realisationTachesIds)->get();
        $isValideOrSoumis = $this->isEtatValideOuSoumis((int) $item->etat_realisation_qcm_id);

        if ($jobManager) {
            $jobManager->initProgress(count($realisationUaPrototypes) + 1);
        }

        $rupService = app(RealisationUaPrototypeService::class);
        $uaService = app(RealisationUaService::class);

        foreach ($realisationUaPrototypes as $rup) {
            $uniteApprentissage = $rup->realisationUa->uniteApprentissage ?? null;
            $uniteApprentissageId = $uniteApprentissage->id ?? null;

            if ($uniteApprentissageId) {
                if ($jobManager) {
                    $jobManager->setLabel("Évaluation de l'UA : " . ($uniteApprentissage->nom ?? ('#' . $uniteApprentissageId)));
                }

                $resultat = $this->calculerNoteUa($item, $uniteApprentissageId);
                if ($resultat['bareme'] > 0 && (bool) $affectationQcmProjet->saise_automatique_note_qcm) {
                    $dataToUpdate = $isValideOrSoumis
                        ? [
                            'note_qcm' => $resultat['note'],
                            'barem_qcm' => $resultat['bareme'],
                            'note' => ($resultat['note'] / $resultat['bareme']) * ($rup->bareme ?? 20),
                        ]
                        : [
                            'note_qcm' => null,
                            'barem_qcm' => null,
                            'note' => null,
                        ];

                    $rupService->update($rup->id, $dataToUpdate);
                    if ($rup->realisationUa) {
                        $uaService->calculerProgression($rup->realisationUa);
                    }
                }

                if ($jobManager) {
                    $jobManager->tick();
                }
            }
        }

        if ($jobManager) {
            $jobManager->setLabel("Finalisation de l'évaluation");
            $jobManager->tick();
        }
    }

    /**
     * Renseigne `date_validation` lors du passage à l'état `VALIDE`.
     *
     * @param array<string, mixed> $data
     * @param mixed $id
     */
    public function beforeUpdateRules(array &$data, $id): void
    {
        $etatValideId = EtatRealisationQcm::where('reference', 'VALIDE')->value('id');
        if ($etatValideId && isset($data['etat_realisation_qcm_id']) && $data['etat_realisation_qcm_id'] == $etatValideId) {
            $item = $this->find($id);
            if ($item && empty($item->date_validation)) {
                $data['date_validation'] = Carbon::now();
            }
        }
    }

    /**
     * Recalcule `note_obtenu` de façon synchrone avant la persistance en base.
     *
     * @param mixed $idOrItem
     * @param array<string, mixed> $data
     * @return mixed
     */
    public function update($idOrItem, array $data)
    {
        $item = $idOrItem instanceof RealisationQcm ? $idOrItem : $this->find($idOrItem);

        if ($item) {
            $targetEtatId = (int) ($data['etat_realisation_qcm_id'] ?? $item->etat_realisation_qcm_id);

            if ($this->isEtatValideOuSoumis($targetEtatId)) {
                if ($item->qcm && $item->qcm->questions()->exists()) {
                    $data['note_obtenu'] = $this->calculerNoteTotaleQcm($item);
                } elseif (!array_key_exists('note_obtenu', $data)) {
                    $data['note_obtenu'] = $item->note_obtenu;
                }
            } elseif (isset($data['etat_realisation_qcm_id'])) {
                $data['note_obtenu'] = null;
            }
        }

        return parent::update($idOrItem, $data);
    }

    /**
     * Traitement asynchrone déclenché par `RealisationQcmObserver` via `JobManager`.
     */
    public function updatedObserverJob(int $id, string $token): void
    {
        $jobManager = new JobManager($token);
        $item = $this->find($id);

        if (!$item) {
            $jobManager->initProgress(1);
            $jobManager->finish();
            return;
        }

        if ($this->isEtatValideOuSoumis((int) $item->etat_realisation_qcm_id)) {
            $this->evaluerUaPrototypes($item, $jobManager);
        } else {
            $jobManager->initProgress(1);
        }

        $jobManager->finish();
    }

    /**
     * Calcule la note et le barème obtenus par l'apprenant pour une UA donnée.
     *
     * @return array{note: float|null, bareme: float}
     */
    public function calculerNoteUa($realisationQcm, $uniteApprentissageId): array
    {
        $note = null;
        $bareme = 0;

        $qcm = $realisationQcm->qcm;
        if (!$qcm) {
            return ['note' => null, 'bareme' => 0];
        }

        $questionsUa = $qcm->questions()->where('unite_apprentissage_id', $uniteApprentissageId)->get();
        $hasReponses = false;

        foreach ($questionsUa as $question) {
            $bareme += $question->bareme;
            $reponse = $realisationQcm->reponseQcms()->where('question_id', $question->id)->first();
            if (!$reponse) {
                continue;
            }

            $hasReponses = true;
            if ($note === null) {
                $note = 0;
            }

            $propositionsCorrectes = $question->propositionReponses()->where('is_correcte', true)->pluck('id')->toArray();
            $propositionsChoisies = $reponse->propositionReponses()->pluck('id')->toArray();
            sort($propositionsCorrectes);
            sort($propositionsChoisies);

            if (!empty($propositionsCorrectes) && $propositionsCorrectes === $propositionsChoisies) {
                $note += $question->bareme;
            }
        }

        if (!$hasReponses && $bareme > 0) {
            $note = null;
        } elseif ($hasReponses && $note === null) {
            $note = 0;
        }

        return ['note' => $note, 'bareme' => $bareme];
    }

    protected function isEtatValideOuSoumis(int $etatId): bool
    {
        if ($etatId <= 0) {
            return false;
        }

        $etatIds = EtatRealisationQcm::whereIn('reference', ['VALIDE', 'SOUMIS'])->pluck('id')->all();

        return in_array($etatId, $etatIds, true);
    }

    protected function calculerNoteTotaleQcm(RealisationQcm $item): float
    {
        $noteTotaleQcm = 0.0;
        $qcm = $item->qcm;
        if (!$qcm) {
            return $noteTotaleQcm;
        }

        $reponsesByQuestion = $item->reponseQcms()
            ->with('propositionReponses:id')
            ->get()
            ->keyBy('question_id');

        $questions = $qcm->questions()->with('propositionReponses:id,question_id,is_correcte')->get();

        foreach ($questions as $question) {
            $reponse = $reponsesByQuestion->get($question->id);
            if (!$reponse) {
                continue;
            }

            $propositionsCorrectes = $question->propositionReponses
                ->where('is_correcte', true)
                ->pluck('id')
                ->sort()
                ->values()
                ->all();

            $propositionsChoisies = $reponse->propositionReponses
                ->pluck('id')
                ->sort()
                ->values()
                ->all();

            if (!empty($propositionsCorrectes) && $propositionsCorrectes === $propositionsChoisies) {
                $noteTotaleQcm += (float) $question->bareme;
            }
        }

        return $noteTotaleQcm;
    }
}
