<?php

namespace Modules\PkgApprentissage\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgApprentissage\Models\RealisationUaProjet;
use Modules\PkgApprentissage\Services\Base\BaseRealisationUaProjetService;
use Modules\PkgApprentissage\Services\Traits\RealisationUa\RealisationUaEvaluationFilterTrait;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service métier RealisationUaProjet — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationUaProjetService extends BaseRealisationUaProjetService
{
    use RealisationUaEvaluationFilterTrait;

    protected array $index_with_relations = [
        'realisationTache.etatRealisationTache.sysColor',
        'realisationTache.tache',
        'realisationTache.realisationProjet.apprenant',
        'realisationTache.realisationProjet.affectationProjet.projet.formateur',
        'realisationUa.uniteApprentissage',
        'realisationUa.realisationUaPrototypes.realisationTache.etatRealisationTache.sysColor',
        'realisationUa.realisationUaPrototypes.realisationTache.tache',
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

    public function afterUpdateRules($item, $id = null): void
    {
        if ($item instanceof RealisationUaProjet && $item->realisation_tache_id) {
            app(RealisationTacheService::class)->syncGlobalNoteFromUaUnits((int) $item->realisation_tache_id, 'projet');
        }
    }

    public function updatedObserverJob(int $id, string $token): void
    {
        $jobManager = new JobManager($token);

        $realisationUaProjet = $this->find($id);
        if (!$realisationUaProjet) {
            return;
        }

        if ($realisationUaProjet->realisation_tache_id) {
            $tache = $realisationUaProjet->realisationTache;

            if ($tache) {
                $jobManager->setLabel("Mise à jour de la note : #{$tache}");
                app(RealisationTacheService::class)->syncGlobalNoteFromUaUnits((int) $tache->id, 'projet');
                $jobManager->tick();
            }
        }

        $jobManager->finish();
    }

    /**
     * Synchronise la note de chaque tâche parente concernée après une édition en masse des unités.
     */
    public function bulkUpdateJob(string $token, array $ids, array $champsCoches, array $valeursChamps): string
    {
        $result = parent::bulkUpdateJob($token, $ids, $champsCoches, $valeursChamps);

        $rtIds = RealisationUaProjet::query()
            ->whereIn('id', array_map('intval', $ids))
            ->whereNotNull('realisation_tache_id')
            ->distinct()
            ->pluck('realisation_tache_id');

        $rtService = app(RealisationTacheService::class);
        foreach ($rtIds as $rtId) {
            $rtService->syncGlobalNoteFromUaUnits((int) $rtId, 'projet');
        }

        return $result;
    }

    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'realisationUa.realisationUaPrototypes.realisationTache.etatRealisationTache.sysColor',
            'realisationUa.realisationUaPrototypes.realisationTache.tache',
        ]);

        $data = parent::serializeItem($item);
        $context = $this->buildUaTaskPayload($item);

        $proto = $item->prototype;
        $prototypeSummary = null;
        if ($proto) {
            $baremeProjet = $context['mobilisation_bareme_projet'] ?? (($proto->bareme ?? 0) / 2);
            $noteProjetProp = ($proto->note !== null && ($proto->bareme ?? 0) > 0)
                ? round((($proto->note / $proto->bareme) * $baremeProjet) * 4) / 4
                : null;
            $rawProto = $proto->realisationTache?->remarques_formateur;
            $plainProto = trim(strip_tags((string) $rawProto));

            $prototypeSummary = [
                'id' => (int) $proto->id,
                'titre' => $proto->realisationTache?->tache?->titre ?? 'Prototype',
                'etat_nom' => $proto->realisationTache?->etatRealisationTache?->nom ?? 'Non défini',
                'etat_color' => $proto->realisationTache?->etatRealisationTache?->sysColor?->hex ?? '#6c757d',
                'note_fmt' => $proto->note !== null ? number_format((float) $proto->note, 2) : '—',
                'bareme' => $proto->bareme ?? 0,
                'proposition_note_fmt' => $noteProjetProp !== null ? number_format((float) $noteProjetProp, 2) : '—',
                'proposition_bareme' => $baremeProjet,
                'comment_excerpt' => $plainProto !== '' ? Str::limit($plainProto, 160) : null,
                'comment_html' => $plainProto !== '' && Str::length($plainProto) > 160 ? $rawProto : null,
                'is_live_coding' => (bool) ($proto->realisationTache?->is_live_coding ?? false),
            ];
        }

        $criteresHtml = $context['criteres_projet_html'] ?? null;

        return array_merge($data, $context, [
            'prototype_summary' => $prototypeSummary,
            'criteres_html' => !empty($criteresHtml) ? $criteresHtml : null,
            'note_fmt' => $item->note !== null ? number_format((float) $item->note, 2, '.', '') : null,
            'bareme_num' => (float) ($item->bareme ?? 0),
            'parent_note' => $item->realisationTache?->note !== null ? (float) $item->realisationTache->note : null,
        ]);
    }
}
