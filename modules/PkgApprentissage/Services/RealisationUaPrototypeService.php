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
        $realisationUaPrototype->loadMissing('realisationUa', 'realisationTache');

        $realisationUa = $realisationUaPrototype->realisationUa;
        $realisationTache = $realisationUaPrototype->realisationTache;
        $realisationProjetId = $realisationTache?->realisation_projet_id;

        if (!$realisationUa || !$realisationProjetId) {
            return;
        }

        $realisationUaProjet = RealisationUaProjet::where('realisation_ua_id', $realisationUa->id)
            ->whereHas('realisationTache', fn ($q) => $q->where('realisation_projet_id', $realisationProjetId))
            ->first();

        if (!$realisationUaProjet) {
            return;
        }

        $realisationProjet = RealisationProjet::with('affectationProjet.projet')->find($realisationProjetId);
        $projet = $realisationProjet?->affectationProjet?->projet;

        if (!$projet || !$projet->is_auto_calcule_note_realisation) {
            return;
        }

        $mobilisationUa = MobilisationUa::where('projet_id', $projet->id)
            ->where('unite_apprentissage_id', $realisationUa->unite_apprentissage_id)
            ->first();

        if (!$mobilisationUa) {
            return;
        }

        $baremeProjet = (float) ($mobilisationUa->bareme_evaluation_projet ?? $realisationUaProjet->bareme ?? 2);
        $baremePrototype = (float) ($mobilisationUa->bareme_evaluation_prototype ?? $realisationUaPrototype->bareme ?? 4);

        $targetNote = $realisationUaProjet->note;
        if ($baremePrototype > 0 && $realisationUaPrototype->note !== null) {
            $noteProjet = ((float) $realisationUaPrototype->note / $baremePrototype) * $baremeProjet;
            $targetNote = round($noteProjet * 4) / 4;
        } elseif ($realisationUaPrototype->note === null) {
            $targetNote = null;
        } else {
            return;
        }

        $currentNote = $realisationUaProjet->note !== null ? round((float) $realisationUaProjet->note, 2) : null;
        $currentBareme = $realisationUaProjet->bareme !== null ? round((float) $realisationUaProjet->bareme, 2) : null;
        $normalizedTargetNote = $targetNote !== null ? round((float) $targetNote, 2) : null;
        $normalizedTargetBareme = round($baremeProjet, 2);

        if ($currentNote !== $normalizedTargetNote || $currentBareme !== $normalizedTargetBareme) {
            $realisationUaProjet->update([
                'note' => $targetNote,
                'bareme' => $baremeProjet,
            ]);
        }

        if ($realisationUaProjet->realisation_tache_id) {
            app(RealisationTacheService::class)->syncGlobalNoteFromUaUnits((int) $realisationUaProjet->realisation_tache_id, 'projet');
        }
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
