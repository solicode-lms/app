<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationUa;

use Illuminate\Database\Eloquent\Model;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Models\RealisationUa;
use Modules\PkgApprentissage\Services\RealisationChapitreService;
use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgCompetences\Models\UniteApprentissage;

trait RealisationUaLifecycleTrait
{
    public function afterCreateRules($realisationUa, $id = null): void
    {
        if (!$realisationUa instanceof RealisationUa) {
            return;
        }

        $realisationChapitreService = new RealisationChapitreService();
        $etatChapitreId = EtatRealisationChapitre::where('code', 'TODO')->value('id');
        $chapitres = $realisationUa->uniteApprentissage?->chapitres ?? collect();

        foreach ($chapitres as $chapitre) {
            $exists = $realisationChapitreService->model
                ->where('realisation_ua_id', $realisationUa->id)
                ->where('chapitre_id', $chapitre->id)
                ->exists();

            if (!$exists) {
                $realisationChapitreService->create([
                    'realisation_ua_id' => $realisationUa->id,
                    'chapitre_id' => $chapitre->id,
                    'etat_realisation_chapitre_id' => $etatChapitreId,
                ]);
            }
        }
    }

    public function afterUpdateRules($realisationUa, $id = null): void
    {
        if (!$realisationUa instanceof RealisationUa) {
            return;
        }

        if (empty($realisationUa->date_debut)) {
            $realisationUa->date_debut = now();
            $realisationUa->save();
        }

        $this->calculerProgression($realisationUa);
    }

    /**
     * Récupère la réalisation UA d'un apprenant pour une unité d'apprentissage donnée.
     */
    public function getOrCreateApprenant(int $apprenantId, int $uniteApprentissageId): RealisationUa
    {
        $realisationUa = $this->model
            ->where('unite_apprentissage_id', $uniteApprentissageId)
            ->whereHas('realisationMicroCompetence', fn ($q) => $q->where('apprenant_id', $apprenantId))
            ->first();

        if ($realisationUa) {
            return $realisationUa;
        }

        $ua = UniteApprentissage::with('microCompetence.competence.module')->findOrFail($uniteApprentissageId);
        $moduleId = $ua->microCompetence?->competence?->module_id;

        if (!$moduleId) {
            throw new \RuntimeException("Impossible de déterminer le module lié à l'unité d'apprentissage #{$uniteApprentissageId}");
        }

        (new RealisationModuleService())->getOrCreateByApprenant($apprenantId, $moduleId);
        $realisationMicroCompetence = (new RealisationMicroCompetenceService())
            ->getOrCreateApprenant($apprenantId, $ua->micro_competence_id);

        $this->model->firstOrCreate([
            'unite_apprentissage_id' => $uniteApprentissageId,
            'realisation_micro_competence_id' => $realisationMicroCompetence->id,
        ]);

        return $this->model
            ->where('unite_apprentissage_id', $uniteApprentissageId)
            ->whereHas('realisationMicroCompetence', fn ($q) => $q->where('apprenant_id', $apprenantId))
            ->firstOrFail();
    }

    /**
     * Trie par défaut les réalisations UA par le code de l'unité d'apprentissage.
     */
    public function defaultSort($query)
    {
        $table = $this->model->getTable();
        $joins = collect($query->getQuery()->joins ?? [])->pluck('table')->all();
        if (!in_array('unite_apprentissages', $joins, true)) {
            $query->join('unite_apprentissages', "{$table}.unite_apprentissage_id", '=', 'unite_apprentissages.id');
        }

        return $query
            ->orderBy('unite_apprentissages.code', 'asc')
            ->select("{$table}.*");
    }

    /**
     * Enrichit la sérialisation JSON pour les onglets EditHasMany ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing(['uniteApprentissage', 'etatRealisationUa.sysColor']);
        $data = parent::serializeItem($item);

        return array_merge($data, [
            'ua_label' => (string) ($item->uniteApprentissage ?? '—'),
            'lecture_pedagogique' => $item->lecture_pedagogique,
            'etat_nom' => $item->etatRealisationUa?->nom ?? '—',
            'etat_color' => $item->etatRealisationUa?->sysColor?->hex ?? '#6c757d',
            'bareme_cache_num' => (float) ($item->bareme_cache ?? 0),
            'bareme_cc_cache_num' => (float) ($item->bareme_cc_cache ?? 0),
        ]);
    }
}
