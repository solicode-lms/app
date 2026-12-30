<?php

namespace Modules\PkgEvaluateurs\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgEvaluateurs\Services\Base\BaseEvaluationRealisationTacheService;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service métier EvaluationRealisationTache — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class EvaluationRealisationTacheService extends BaseEvaluationRealisationTacheService
{
    protected array $index_with_relations = [
        'evaluateur',
        'evaluationRealisationProjet',
        'realisationTache.tache.livrables.natureLivrable',
        'realisationTache.realisationProjet.apprenant',
        'realisationTache.livrablesRealisations.livrable.taches',
        'realisationTache.livrablesRealisations.livrable.natureLivrable',
    ];

    /**
     * Sérialise la tâche, les livrables réalisés/manquants et le barème sans N+1 pour l'UI ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'evaluateur',
            'realisationTache.tache.livrables.natureLivrable',
            'realisationTache.livrablesRealisations.livrable.taches',
            'realisationTache.livrablesRealisations.livrable.natureLivrable',
        ]);

        $data = parent::serializeItem($item);
        $user = Auth::user();
        $isFormateur = (bool) ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['formateur', 'responsable-formation', 'root']));

        $rt = $item->realisationTache;
        $tache = $rt?->tache;
        $bareme = $tache?->note !== null ? round((float) $tache->note, 2) : null;

        $livrablesAttendus = $tache?->livrables ?? collect();
        $realises = ($rt?->livrablesRealisations ?? collect())
            ->filter(static fn ($r) => $r->livrable?->taches?->pluck('id')->contains($rt?->tache_id));
        $livrablesRealisesIds = $realises->pluck('livrable_id')->all();

        $livrablesRealises = [];
        foreach ($realises as $realisation) {
            $liv = $realisation->livrable;
            $formateurOnly = (bool) ($liv?->is_affichable_seulement_par_formateur ?? false);
            $titreLiv = (string) ($liv?->titre ?? '—');
            $titreReal = (string) ($realisation->titre ?? '');
            $norm1 = Str::lower(preg_replace('/[^a-z0-9]/i', '', Str::ascii($titreLiv)));
            $norm2 = Str::lower(preg_replace('/[^a-z0-9]/i', '', Str::ascii($titreReal)));

            $livrablesRealises[] = [
                'id' => (int) $realisation->id,
                'titre' => $titreLiv,
                'sous_titre' => ($norm1 !== $norm2 && $titreReal !== '') ? $titreReal : null,
                'lien' => (!$formateurOnly || $isFormateur) ? $realisation->lien : null,
                'icon' => $this->resolveLivrableIcon((string) ($liv?->natureLivrable?->nom ?? '')),
            ];
        }

        $livrablesManquants = [];
        foreach ($livrablesAttendus as $livrable) {
            if (in_array($livrable->id, $livrablesRealisesIds, true)) {
                continue;
            }
            $formateurOnly = (bool) ($livrable->is_affichable_seulement_par_formateur ?? false);
            if ($formateurOnly && !$isFormateur) {
                continue;
            }
            $livrablesManquants[] = [
                'id' => (int) $livrable->id,
                'titre' => (string) $livrable->titre,
                'icon' => $this->resolveLivrableIcon((string) ($livrable->natureLivrable?->nom ?? '')),
            ];
        }

        return array_merge($data, [
            'tache_titre' => $tache ? (string) $tache : null,
            'tache_description' => $tache?->description ? trim(strip_tags((string) $tache->description)) : null,
            'evaluateur_label' => $item->evaluateur ? (string) $item->evaluateur : null,
            'max_note' => $bareme,
            'note_fmt' => $item->note !== null ? number_format((float) $item->note, 2, '.', '') : '—',
            'bareme_fmt' => $bareme !== null ? number_format($bareme, 2, '.', '') : null,
            'livrables_realises' => $livrablesRealises,
            'livrables_manquants' => $livrablesManquants,
        ]);
    }

    /**
     * Met à jour la moyenne sur `RealisationTache` et recalcule l'état d'`EvaluationRealisationProjet`.
     */
    public function afterUpdateRules($evaluationRealisationTache): void
    {
        DB::transaction(function () use ($evaluationRealisationTache) {
            $realisationTacheService = app(RealisationTacheService::class);
            $evaluationRealisationProjetService = app(EvaluationRealisationProjetService::class);

            $evaluationRealisationTache->loadMissing([
                'realisationTache.evaluationRealisationTaches',
                'evaluationRealisationProjet.evaluationRealisationTaches',
            ]);

            $realisationTache = $evaluationRealisationTache->realisationTache;
            if ($realisationTache) {
                $averageNote = $realisationTache->evaluationRealisationTaches->avg('note');
                $realisationTacheService->update($realisationTache, [
                    'note' => $averageNote,
                ]);

                if ($evaluationRealisationTache->note !== null) {
                    $realisationTache->loadMissing(['tache:id,titre', 'realisationProjet.apprenant:id,user_id']);
                    $apprenantUserId = $realisationTache->realisationProjet?->apprenant?->user_id;
                    if ($apprenantUserId) {
                        $tacheTitre = (string) ($realisationTache->tache?->titre ?? __('Tâche'));
                        app(NotificationService::class)->notifyLearnerSafe(
                            (int) $apprenantUserId,
                            __('Note attribuée : :titre', ['titre' => $tacheTitre]),
                            __('Une note d’évaluation (:note) a été enregistrée sur votre tâche « :titre ».', [
                                'note' => number_format((float) $evaluationRealisationTache->note, 2, '.', ''),
                                'titre' => $tacheTitre,
                            ]),
                            [
                                'lien' => NotificationService::realisationTacheLink((int) $realisationTache->id),
                                'realisationTache' => (int) $realisationTache->id,
                            ],
                            NotificationType::EVALUATION_NOTE->value,
                            NotificationService::PRIORITY_NORMAL,
                            false,
                            "eval_note:{$realisationTache->id}"
                        );
                    }
                }
            }

            $evaluationRealisationProjet = $evaluationRealisationTache->evaluationRealisationProjet;
            if ($evaluationRealisationProjet) {
                $evaluationRealisationTaches = $evaluationRealisationProjet->evaluationRealisationTaches;
                $allNotesNull = $evaluationRealisationTaches->every(static fn ($t) => is_null($t->note));
                $allEvaluated = $evaluationRealisationTaches->every(static fn ($t) => !is_null($t->note));
                $newEtatCode = $allNotesNull ? 'A_FAIRE' : ($allEvaluated ? 'TERMINEE' : 'EN_VALIDATION');

                $etat = $this->getEtatEvaluationProjetByCode($newEtatCode);
                if ($etat) {
                    $evaluationRealisationProjetService->update($evaluationRealisationProjet, [
                        'etat_evaluation_projet_id' => $etat->id,
                    ]);
                }
            }
        });
    }

    /**
     * Résout un état d'évaluation de projet par code (avec cache statique).
     */
    protected function getEtatEvaluationProjetByCode(string $code): ?EtatEvaluationProjet
    {
        static $cache = [];

        if (!array_key_exists($code, $cache)) {
            $cache[$code] = EtatEvaluationProjet::where('code', $code)->first();
        }

        return $cache[$code];
    }

    /**
     * Trie par défaut les évaluations de tâches selon l'ordre pédagogique de la tâche.
     */
    public function defaultSort($query)
    {
        $table = $query->getModel()->getTable();

        return $query
            ->select("{$table}.*")
            ->leftJoin('realisation_taches as rt', 'rt.id', '=', "{$table}.realisation_tache_id")
            ->leftJoin('taches as t', 't.id', '=', 'rt.tache_id')
            ->orderBy('t.ordre', 'asc')
            ->orderBy("{$table}.id", 'asc');
    }

    protected function resolveLivrableIcon(string $type): string
    {
        return match (Str::lower(trim($type))) {
            'code' => 'fas fa-code',
            'rapport' => 'fas fa-file-alt',
            'présentation', 'presentation' => 'fas fa-chalkboard',
            'documentation' => 'fas fa-book',
            'prototype' => 'fas fa-cube',
            'vidéo', 'video' => 'fas fa-video',
            'diagramme' => 'fas fa-project-diagram',
            'test' => 'fas fa-vial',
            default => 'fas fa-file',
        };
    }
}
