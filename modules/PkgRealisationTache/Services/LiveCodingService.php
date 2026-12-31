<?php

namespace Modules\PkgRealisationTache\Services;

use Illuminate\Support\Facades\DB;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\LiveCoding;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\Base\BaseLiveCodingService;

/**
 * Service métier LiveCoding — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class LiveCodingService extends BaseLiveCodingService
{
    /**
     * Enregistre automatiquement une tentative de Live Coding lors de l'évaluation formateur.
     *
     * @param RealisationTache $realisationTache
     * @param string $etatWorkflowCode ('APPROVED', 'VALIDE_INTERMEDIAIRE', 'EN_RATTRAPAGE', 'NOT_VALIDATED')
     * @return LiveCoding|null
     */
    public function enregistrerTentativeLiveCoding(RealisationTache $realisationTache, string $etatWorkflowCode): ?LiveCoding
    {
        if (!$realisationTache->isPrototype()) {
            return null;
        }

        $estValide = in_array($etatWorkflowCode, WorkflowTacheEnum::validatedValues(), true);

        // Anti-doublon : si le Prototype de cette tâche est déjà validé (ex. VALIDE_INTERMEDIAIRE -> APPROVED), ne pas créer de 2e ligne
        if ($estValide) {
            $existingValidated = LiveCoding::where('realisation_tache_id', $realisationTache->id)
                ->where('est_valide', true)
                ->first();
            if ($existingValidated) {
                $this->synchroniserCacheGatingDepuisLiveCodings($realisationTache);

                return $existingValidated;
            }
        }

        $nbExistants = LiveCoding::where('realisation_tache_id', $realisationTache->id)->count();
        $tentative = $nbExistants + 1;

        $liveCoding = LiveCoding::create([
            'reference' => 'LC-RT' . $realisationTache->id . '-' . $tentative . '-' . substr(uniqid(), -4),
            'realisation_tache_id' => $realisationTache->id,
            'tentative' => $tentative,
            'est_valide' => $estValide,
            'date_passage' => now(),
            'commentaire' => $realisationTache->remarque_evaluateur ?? null,
        ]);

        $this->synchroniserCacheGatingDepuisLiveCodings($realisationTache);

        return $liveCoding;
    }

    /**
     * Recalcule et synchronise les champs de cache Gating (R_gating) sur realisation_projets
     * à partir des enregistrements réels dans live_codings (filtrés strictement sur la phase N2).
     *
     * @param RealisationTache $realisationTache
     * @return void
     */
    public function synchroniserCacheGatingDepuisLiveCodings(RealisationTache $realisationTache): void
    {
        $projetId = $realisationTache->realisation_projet_id;
        if (!$projetId) {
            return;
        }

        $liveCodings = LiveCoding::whereHas('realisationTache', function ($q) use ($projetId) {
            $q->where('realisation_projet_id', $projetId)
                ->whereHas('tache.phaseEvaluation', static fn ($pe) => $pe->where('code', 'N2'));
        })->orderBy('date_passage', 'asc')->orderBy('id', 'asc')->get();

        if ($liveCodings->isEmpty()) {
            DB::table('realisation_projets')->where('id', $projetId)->update([
                'cache_nombre_tentatives_prototype' => 0,
                'cache_est_valide_prototype_premier_essai' => null,
                'cache_date_validation_prototype' => null,
                'updated_at' => now(),
            ]);
            return;
        }

        $premiereTentative = $liveCodings->first();
        $tentativeValidee = $liveCodings->firstWhere('est_valide', true);

        DB::table('realisation_projets')->where('id', $projetId)->update([
            'cache_nombre_tentatives_prototype' => $liveCodings->count(),
            'cache_est_valide_prototype_premier_essai' => (bool) $premiereTentative->est_valide,
            'cache_date_validation_prototype' => $tentativeValidee?->date_passage ?? null,
            'updated_at' => now(),
        ]);
    }

    /**
     * Hook exécuté après la création d'une tentative.
     */
    public function afterCreateRules($item): void
    {
        if ($item && $item->realisationTache) {
            $this->synchroniserCacheGatingDepuisLiveCodings($item->realisationTache);
        }
    }

    /**
     * Hook exécuté après la modification d'une tentative.
     */
    public function afterUpdateRules($item, $id): void
    {
        if ($item && $item->realisationTache) {
            $this->synchroniserCacheGatingDepuisLiveCodings($item->realisationTache);
        }
    }

    /**
     * Hook exécuté après la suppression d'une tentative.
     */
    public function afterDeleteRules($item, $id): void
    {
        if ($item && $item->realisationTache) {
            $this->synchroniserCacheGatingDepuisLiveCodings($item->realisationTache);
        }
    }
}

