<?php

namespace Modules\PkgEvaluateurs\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgEvaluateurs\Models\Evaluateur;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationProjet;
use Modules\PkgEvaluateurs\Services\Base\BaseEvaluationRealisationProjetService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Service métier EvaluationRealisationProjet — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class EvaluationRealisationProjetService extends BaseEvaluationRealisationProjetService
{
    protected array $index_with_relations = [
        'realisationProjet',
        'realisationProjet.apprenant',
        'realisationProjet.affectationProjet',
        'evaluateur',
        'etatEvaluationProjet.sysColor',
    ];

    /**
     * Initialise les filtres V3 stateless sans ViewState ni SessionState.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];
        $user = Auth::user();
        $isAdmin = (bool) ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root']));
        $isEvaluateur = (bool) ($user && method_exists($user, 'hasRole') && $user->hasRole(Role::EVALUATEUR_ROLE));
        $evaluateurId = ($user && $isEvaluateur)
            ? Evaluateur::where('user_id', $user->id)->value('id')
            : null;

        if ($isAdmin || !$isEvaluateur) {
            $groupes = app(GroupeService::class)->getGroupesAvecAffectationProjetEvaluateurs();
            $this->fieldsFilterable[] = $this->generateRelationFilter(
                __('PkgApprenants::groupe.plural'),
                'RealisationProjet.AffectationProjet.Groupe_id',
                Groupe::class,
                'code',
                'id',
                $groupes,
                "[name='RealisationProjet.Affectation_projet_id']",
                Route::has('affectationProjets.getDataHasEvaluateurs') ? route('affectationProjets.getDataHasEvaluateurs') : null,
                'groupe_id'
            );
        }

        $affectationProjetService = app(AffectationProjetService::class);
        $affectationProjets = (!$isAdmin && $isEvaluateur && $evaluateurId)
            ? $affectationProjetService->getAffectationProjetsByEvaluateurId($evaluateurId)
            : $affectationProjetService->getAffectationProjetsAvecEvaluateurs();

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgRealisationProjets::affectationProjet.plural'),
            'RealisationProjet.Affectation_projet_id',
            AffectationProjet::class,
            'id',
            'id',
            $affectationProjets
        );

        $apprenants = (!$isAdmin && $isEvaluateur && $evaluateurId)
            ? app(ApprenantService::class)->getApprenantsHasEvaluationRealisationProjetByEvaluateur($evaluateurId)
            : Apprenant::orderBy('nom')->orderBy('prenom')->get();

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::apprenant.plural'),
            'RealisationProjet.Apprenant_id',
            Apprenant::class,
            'id',
            'id',
            $apprenants
        );

        if (!$this->shouldScopeByOwnership()) {
            $evaluateurIds = $this->getAvailableFilterValues('evaluateur_id');
            $evaluateurs = app(EvaluateurService::class)->getByIds($evaluateurIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgEvaluateurs::evaluateur.plural'),
                'evaluateur_id',
                Evaluateur::class,
                'nom',
                $evaluateurs
            );
        }

        $etatIds = $this->getAvailableFilterValues('etat_evaluation_projet_id');
        $etats = app(EtatEvaluationProjetService::class)->getByIds($etatIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgEvaluateurs::etatEvaluationProjet.plural'),
            'etat_evaluation_projet_id',
            EtatEvaluationProjet::class,
            'code',
            $etats
        );
    }

    /**
     * Sérialise les attributs dynamiques (`nomApprenant`, `note`, `bareme_note`) et la moyenne du projet.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'realisationProjet.apprenant',
            'realisationProjet.affectationProjet',
            'evaluateur',
            'etatEvaluationProjet.sysColor',
        ]);

        $data = parent::serializeItem($item);

        $rp = $item->realisationProjet;
        $apprenant = $rp?->apprenant;
        $nomApprenant = $item->nomApprenant;
        if (empty($nomApprenant) && $apprenant) {
            $nomApprenant = trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? ''));
        }

        $hasDynamicNote = array_key_exists('note', $item->getAttributes());
        $hasDynamicBareme = array_key_exists('bareme_note', $item->getAttributes());

        if ($hasDynamicNote && $hasDynamicBareme) {
            $note = $item->note !== null ? (float) $item->note : null;
            $baremeNote = $item->bareme_note !== null ? (float) $item->bareme_note : null;
        } else {
            $item->loadMissing('evaluationRealisationTaches.realisationTache.tache');
            $tachesNotees = $item->evaluationRealisationTaches->filter(static fn ($t) => !is_null($t->note));
            $note = $tachesNotees->isNotEmpty() ? (float) $tachesNotees->sum('note') : null;
            $baremeNote = $tachesNotees->isNotEmpty()
                ? (float) $tachesNotees->sum(static fn ($t) => (float) ($t->realisationTache?->tache?->note ?? 0))
                : null;
        }

        $projetNote = $rp?->note_cache !== null
            ? (float) $rp->note_cache
            : ($rp?->note !== null ? (float) $rp->note : null);
        $projetBareme = $rp?->bareme_cache !== null
            ? (float) $rp->bareme_cache
            : ($rp?->bareme_note !== null ? (float) $rp->bareme_note : null);

        return array_merge($data, [
            'realisationProjet_label' => $rp ? trim((string) $rp) : null,
            'evaluateur_label' => $item->evaluateur ? trim((string) $item->evaluateur) : null,
            'nomApprenant' => $nomApprenant ?: '—',
            'note' => $note !== null ? round($note, 2) : null,
            'note_fmt' => $note !== null ? number_format($note, 2, '.', '') : null,
            'bareme_note' => $baremeNote !== null ? round($baremeNote, 2) : null,
            'bareme_note_fmt' => $baremeNote !== null ? number_format($baremeNote, 2, '.', '') : null,
            'projet_note_moyenne_fmt' => $projetNote !== null ? number_format($projetNote, 2, '.', '') : null,
            'projet_bareme_note_fmt' => $projetBareme !== null ? number_format($projetBareme, 2, '.', '') : null,
        ]);
    }

    /**
     * Synchronise les enregistrements `evaluation_realisation_projets` pour tous les évaluateurs
     * actuellement affectés à l'affectation de projet.
     *
     * @param  AffectationProjet  $affectationProjet
     */
    public function SyncEvaluationRealisationProjet($affectationProjet): void
    {
        $evaluateursAssignes = $affectationProjet
            ->evaluateurs()
            ->pluck('evaluateurs.id')
            ->map(static fn ($id) => (int) $id)
            ->toArray();

        $defaultEtat = EtatEvaluationProjet::orderBy('ordre')->first();
        $defaultEtatId = $defaultEtat?->id;

        $realisationProjets = $affectationProjet->realisationProjets;
        foreach ($realisationProjets as $realisationProjet) {
            $realisationProjetId = $realisationProjet->id;

            $existingRecords = EvaluationRealisationProjet::query()
                ->where('realisation_projet_id', $realisationProjetId)
                ->get(['id', 'evaluateur_id'])
                ->keyBy('evaluateur_id');

            DB::transaction(function () use ($realisationProjetId, $evaluateursAssignes, $existingRecords, $defaultEtatId) {
                foreach ($evaluateursAssignes as $evalId) {
                    if (!isset($existingRecords[$evalId])) {
                        $this->create([
                            'realisation_projet_id' => $realisationProjetId,
                            'evaluateur_id' => $evalId,
                            'etat_evaluation_projet_id' => $defaultEtatId,
                            'date_evaluation' => now(),
                        ]);
                    }
                }

                $evaluateursExistants = $existingRecords->keys()->map(static fn ($id) => (int) $id)->toArray();
                $toDelete = array_diff($evaluateursExistants, $evaluateursAssignes);
                if (!empty($toDelete)) {
                    EvaluationRealisationProjet::query()
                        ->where('realisation_projet_id', $realisationProjetId)
                        ->whereIn('evaluateur_id', $toDelete)
                        ->delete();
                }
            });
        }
    }

    /**
     * Crée automatiquement les `EvaluationRealisationTache` associées aux tâches notées du projet.
     */
    public function afterCreateRules($evaluationRealisationProjet, $id = null): void
    {
        $realisationTaches = RealisationTache::with('tache')
            ->where('realisation_projet_id', $evaluationRealisationProjet->realisation_projet_id)
            ->get();

        $evaluationTacheService = app(EvaluationRealisationTacheService::class);

        foreach ($realisationTaches as $tache) {
            if ($tache->tache && !empty($tache->tache->projet_origine_note_id)) {
                continue;
            }

            $evaluationTacheService->create([
                'evaluation_realisation_projet_id' => $evaluationRealisationProjet->id,
                'realisation_tache_id' => $tache->id,
                'evaluateur_id' => $evaluationRealisationProjet->evaluateur_id,
                'note' => null,
                'message' => null,
            ]);
        }
    }
}
