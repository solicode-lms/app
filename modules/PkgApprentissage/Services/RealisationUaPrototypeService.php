<?php

namespace Modules\PkgApprentissage\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgApprentissage\Models\RealisationUaProjet;
use Modules\PkgApprentissage\Models\RealisationUaPrototype;
use Modules\PkgApprentissage\Services\Base\BaseRealisationUaPrototypeService;
use Modules\PkgApprentissage\Services\Traits\RealisationUa\RealisationUaEvaluationFilterTrait;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service métier RealisationUaPrototype — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationUaPrototypeService extends BaseRealisationUaPrototypeService
{
    use RealisationUaEvaluationFilterTrait;

    protected array $index_with_relations = [
        'realisationTache.etatRealisationTache.sysColor',
        'realisationTache.tache',
        'realisationTache.realisationProjet.apprenant',
        'realisationTache.realisationProjet.affectationProjet.projet.formateur',
        'realisationUa.uniteApprentissage',
        'reponseQcms',
    ];

    public function beforeUpdateRules(array &$data, $id = null): void
    {
        if (!array_key_exists('note', $data)) {
            return;
        }

        if ($data['note'] === '' || $data['note'] === null) {
            $data['note'] = null;
            return;
        }

        $note = max(0.0, (float) $data['note']);
        $bareme = array_key_exists('bareme', $data) && $data['bareme'] !== '' && $data['bareme'] !== null
            ? (float) $data['bareme']
            : (float) ($id ? ($this->find((int) $id)?->bareme ?? 0) : 0);

        $data['note'] = $bareme > 0 ? min($note, $bareme) : $note;
    }

    public function updatedObserverJob(int $id, string $token): void
    {
        $jobManager = new JobManager($token);
        $jobManager->initProgress(1);

        /** @var RealisationUaPrototype|null $realisationUaPrototype */
        $realisationUaPrototype = RealisationUaPrototype::find($id);
        if (!$realisationUaPrototype) {
            $jobManager->finish();
            return;
        }

        if ($jobManager->isDirty('note') || $jobManager->isDirty('bareme')) {
            if ($realisationUaPrototype->realisation_tache_id) {
                $jobManager->setLabel("Mise à jour de la note de la tâche #{$realisationUaPrototype->realisation_tache_id}");
                app(RealisationTacheService::class)->syncGlobalNoteFromUaUnits((int) $realisationUaPrototype->realisation_tache_id, 'prototype');
            }
            $this->syncNoteToRealisationUaProjet($realisationUaPrototype);
        }

        $jobManager->tick();
        $jobManager->finish();
    }

    /**
     * Synchronise la note de chaque tâche parente concernée après une édition en masse des unités.
     */
    public function bulkUpdateJob(string $token, array $ids, array $champsCoches, array $valeursChamps): string
    {
        $result = parent::bulkUpdateJob($token, $ids, $champsCoches, $valeursChamps);

        $rtIds = RealisationUaPrototype::query()
            ->whereIn('id', array_map('intval', $ids))
            ->whereNotNull('realisation_tache_id')
            ->distinct()
            ->pluck('realisation_tache_id');

        $rtService = app(RealisationTacheService::class);
        foreach ($rtIds as $rtId) {
            $rtService->syncGlobalNoteFromUaUnits((int) $rtId, 'prototype');
        }

        return $result;
    }

    /**
     * Synchronise immédiatement la note globale de la tâche parente et la proposition sur RealisationUaProjet.
     */
    public function afterUpdateRules($item, $id = null): void
    {
        /** @var RealisationUaPrototype $realisationUaPrototype */
        $realisationUaPrototype = $item;
        if ($realisationUaPrototype->realisation_tache_id) {
            app(RealisationTacheService::class)->syncGlobalNoteFromUaUnits((int) $realisationUaPrototype->realisation_tache_id, 'prototype');
        }

        $this->syncNoteToRealisationUaProjet($realisationUaPrototype);
    }

    /**
     * Propage la note d'une évaluation UA Prototype vers l'évaluation UA Projet associée
     * (lorsque le calcul automatique sur le projet est activé) et met à jour la tâche N3 parente.
     */
    public function syncNoteToRealisationUaProjet(RealisationUaPrototype $realisationUaPrototype): void
    {
        $this->syncManyNotesToRealisationUaProjet([$realisationUaPrototype], $realisationUaPrototype->realisationTache, false);
    }

    /**
     * Propage en lot les notes d'un ensemble de RealisationUaPrototype vers les RealisationUaProjet associées
     * en préchargeant les relations sans requête N+1 ni boucle synchrone d'observers.
     *
     * @param iterable<int, RealisationUaPrototype> $prototypes
     * @return array<int, int> IDs distincts des tâches N3 mises à jour
     */
    public function syncManyNotesToRealisationUaProjet(
        iterable $prototypes,
        ?\Modules\PkgRealisationTache\Models\RealisationTache $sourceTask = null,
        bool $saveQuietly = false
    ): array {
        $protos = new \Illuminate\Database\Eloquent\Collection(
            collect($prototypes)
                ->filter(static fn ($item) => $item instanceof RealisationUaPrototype)
                ->values()
                ->all()
        );

        if ($protos->isEmpty()) {
            return [];
        }

        $protos->loadMissing([
            'realisationUa:id,unite_apprentissage_id',
            'realisationTache:id,realisation_projet_id',
        ]);

        $rpIds = $protos
            ->map(static fn (RealisationUaPrototype $p) => $p->realisationTache?->realisation_projet_id ?? $sourceTask?->realisation_projet_id)
            ->filter()
            ->map(static fn ($id) => (int) $id)
            ->unique()
            ->values();

        $uaIds = $protos
            ->map(static fn (RealisationUaPrototype $p) => $p->realisation_ua_id)
            ->filter()
            ->map(static fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($rpIds->isEmpty() || $uaIds->isEmpty()) {
            return [];
        }

        $realisationProjets = RealisationProjet::query()
            ->with('affectationProjet.projet:id,is_auto_calcule_note_realisation')
            ->whereIn('id', $rpIds)
            ->get(['id', 'affectation_projet_id'])
            ->keyBy('id');

        $autoRpToProjet = [];
        foreach ($realisationProjets as $rpId => $rp) {
            $projet = $rp->affectationProjet?->projet;
            if ($projet && $projet->is_auto_calcule_note_realisation) {
                $autoRpToProjet[(int) $rpId] = (int) $projet->id;
            }
        }

        if (empty($autoRpToProjet)) {
            return [];
        }

        $uniteIds = $protos
            ->map(static fn (RealisationUaPrototype $p) => $p->realisationUa?->unite_apprentissage_id)
            ->filter()
            ->map(static fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($uniteIds->isEmpty()) {
            return [];
        }

        $mobilisations = MobilisationUa::query()
            ->whereIn('projet_id', array_values(array_unique(array_values($autoRpToProjet))))
            ->whereIn('unite_apprentissage_id', $uniteIds)
            ->get(['id', 'projet_id', 'unite_apprentissage_id', 'bareme_evaluation_prototype', 'bareme_evaluation_projet'])
            ->keyBy(static fn ($m) => $m->projet_id . ':' . $m->unite_apprentissage_id);

        $uapMap = RealisationUaProjet::query()
            ->whereIn('realisation_ua_id', $uaIds)
            ->whereHas('realisationTache', static fn ($q) => $q->whereIn('realisation_projet_id', array_keys($autoRpToProjet)))
            ->with('realisationTache:id,realisation_projet_id')
            ->get(['id', 'realisation_tache_id', 'realisation_ua_id', 'note', 'bareme'])
            ->keyBy(static fn (RealisationUaProjet $uap) => ($uap->realisationTache?->realisation_projet_id ?? 0) . ':' . $uap->realisation_ua_id);

        if ($uapMap->isEmpty()) {
            return [];
        }

        $affectedN3RtIds = [];

        foreach ($protos as $proto) {
            $rpId = (int) ($proto->realisationTache?->realisation_projet_id ?? $sourceTask?->realisation_projet_id ?? 0);
            $uniteId = (int) ($proto->realisationUa?->unite_apprentissage_id ?? 0);
            $projetId = $autoRpToProjet[$rpId] ?? 0;

            if (!$rpId || !$uniteId || !$projetId) {
                continue;
            }

            /** @var MobilisationUa|null $mobilisationUa */
            $mobilisationUa = $mobilisations->get($projetId . ':' . $uniteId);
            /** @var RealisationUaProjet|null $realisationUaProjet */
            $realisationUaProjet = $uapMap->get($rpId . ':' . $proto->realisation_ua_id);

            if (!$mobilisationUa || !$realisationUaProjet) {
                continue;
            }

            $baremeProjet = (float) ($mobilisationUa->bareme_evaluation_projet ?? $realisationUaProjet->bareme ?? 2);
            $baremePrototype = (float) ($mobilisationUa->bareme_evaluation_prototype ?? $proto->bareme ?? 4);

            if ($baremePrototype > 0 && $proto->note !== null) {
                $targetNote = round((((float) $proto->note / $baremePrototype) * $baremeProjet) * 4) / 4;
            } elseif ($proto->note === null) {
                $targetNote = null;
            } else {
                continue;
            }

            $currentNote = $realisationUaProjet->note !== null ? round((float) $realisationUaProjet->note, 2) : null;
            $currentBareme = $realisationUaProjet->bareme !== null ? round((float) $realisationUaProjet->bareme, 2) : null;
            $normalizedTargetNote = $targetNote !== null ? round((float) $targetNote, 2) : null;
            $normalizedTargetBareme = round($baremeProjet, 2);

            if ($currentNote !== $normalizedTargetNote || $currentBareme !== $normalizedTargetBareme) {
                $realisationUaProjet->note = $targetNote;
                $realisationUaProjet->bareme = $baremeProjet;
                if ($saveQuietly) {
                    $realisationUaProjet->saveQuietly();
                } else {
                    $realisationUaProjet->save();
                }
                if ($realisationUaProjet->realisation_tache_id) {
                    $affectedN3RtIds[(int) $realisationUaProjet->realisation_tache_id] = (int) $realisationUaProjet->realisation_tache_id;
                }
            }
        }

        if (!empty($affectedN3RtIds)) {
            $rtService = app(RealisationTacheService::class);
            foreach ($affectedN3RtIds as $rtN3Id) {
                $rtService->syncGlobalNoteFromUaUnits($rtN3Id, 'projet', $saveQuietly);
            }
        }

        return array_values($affectedN3RtIds);
    }

    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $context = $this->buildUaTaskPayload($item);

        $qcmPourcentage = ($item->barem_qcm ?? 0) > 0
            ? round((($item->note_qcm ?? 0) / $item->barem_qcm) * 100)
            : null;
        $criteresHtml = $context['criteres_prototype_html'] ?? null;

        return array_merge($data, $context, [
            'qcm_pourcentage' => $qcmPourcentage,
            'note_qcm' => $item->note_qcm,
            'barem_qcm' => $item->barem_qcm,
            'criteres_html' => !empty($criteresHtml) ? $criteresHtml : null,
            'note_fmt' => $item->note !== null ? number_format((float) $item->note, 2, '.', '') : null,
            'bareme_num' => (float) ($item->bareme ?? 0),
            'parent_note' => $item->realisationTache?->note !== null ? (float) $item->realisationTache->note : null,
        ]);
    }
}
