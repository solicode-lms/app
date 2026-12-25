<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

/**
 * Sous-trait dédié à la classification par parcours (N1/N2/N3/AUTRE)
 * et à l'agrégation en groupes pour le widget W-03 (Activité du groupe en séance).
 */
trait RealisationTacheWidgetDebutSeanceGroupTrait
{
    /**
     * Résout le niveau de parcours (N1 / N2 / N3 / AUTRE) d'une tâche
     * en priorisant `phaseEvaluation.code` puis `phaseProjet.code` / `chapitre_id`.
     *
     * @param mixed $tache
     * @return array{
     *     parcours_code: string,
     *     parcours_label: string,
     *     color_bg: string,
     *     phase_projet_code: string|null,
     *     is_live_coding_prototype: bool
     * }
     */
    public function resolveParcoursNiveau($tache): array
    {
        $phaseEvalCode = strtoupper(trim((string) ($tache?->phaseEvaluation?->code ?? '')));
        $phaseProjetCode = strtoupper(trim((string) ($tache?->phaseProjet?->code ?? '')));

        if (in_array($phaseEvalCode, ['N1', 'N2', 'N3'], true)) {
            $code = $phaseEvalCode;
        } elseif ($phaseProjetCode === 'APPRENTISSAGE' || !empty($tache?->chapitre_id)) {
            $code = 'N1';
        } elseif (in_array($phaseProjetCode, ['PROTOTYPE', 'LIVE_CODING'], true)) {
            $code = 'N2';
        } elseif (in_array($phaseProjetCode, ['BESOINS', 'ANALYSE', 'CONCEPTION', 'REALISATION', 'PRESENTATION'], true)) {
            $code = 'N3';
        } else {
            $code = 'AUTRE';
        }

        $meta = $this->parcoursMeta($code);
        $isLiveCodingPrototype = $code === 'N2'
            && ($phaseProjetCode === 'LIVE_CODING' || (bool) ($tache?->is_live_coding_task ?? false));

        return [
            'parcours_code' => $code,
            'parcours_label' => $meta['label'],
            'color_bg' => $meta['color_bg'],
            'phase_projet_code' => $phaseProjetCode !== '' ? $phaseProjetCode : null,
            'is_live_coding_prototype' => $isLiveCodingPrototype,
        ];
    }

    /**
     * Retourne le libellé et la couleur officiels d'un niveau de parcours.
     *
     * @return array{label: string, color_bg: string}
     */
    protected function parcoursMeta(string $code): array
    {
        return match ($code) {
            'N1' => ['label' => 'Parcours-N1 · Imiter (Tuto)', 'color_bg' => '#17a2b8'],
            'N2' => ['label' => 'Parcours-N2 · Prototype & Live Coding', 'color_bg' => '#6f42c1'],
            'N3' => ['label' => 'Parcours-N3 · Réalisation', 'color_bg' => '#28a745'],
            default => ['label' => 'Phase non définie', 'color_bg' => '#6c757d'],
        };
    }

    /**
     * Construit le résultat vide complet lorsque aucun projet actif n'est trouvé.
     *
     * @return array<string, mixed>
     */
    protected function emptyDebutSeanceResult(): array
    {
        return [
            'has_active_projects' => false,
            'total_apprenants' => 0,
            'presents_count' => 0,
            'conformite_pct' => null,
            'parcours_counts' => ['N1' => 0, 'N2' => 0, 'N3' => 0, 'AUTRE' => 0],
            'grands_problemes_count' => 0,
            'sans_tache_30min_count' => 0,
            'transition_count' => 0,
            'zero_count' => 0,
            'multi_count' => 0,
            'ok_count' => 0,
            'absents_count' => 0,
            'over_30min_count' => 0,
            'anomalies_count' => 0,
            'groups' => [
                'grands_problemes' => [],
                'sans_tache_30min' => [],
                'en_cours_par_niveau' => [],
                'transition_moins_30min' => [],
                'absents' => [],
                'par_groupe' => [],
            ],
            'items' => [],
        ];
    }

    /**
     * Regroupe les apprenants en 5 catégories exclusives + synthèse agrégée par groupe.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    protected function buildActiviteSeanceGroups(array $items): array
    {
        $grandsProblemes = [];
        $sansTache30 = [];
        $enCoursByLevel = [];
        $transition = [];
        $absents = [];
        $parGroupeMap = [];

        $presentsCount = 0;
        $okPresentsCount = 0;
        $parcoursCounts = ['N1' => 0, 'N2' => 0, 'N3' => 0, 'AUTRE' => 0];

        foreach ($items as $item) {
            $gid = $item['groupe_id'] ?? 0;
            $gNom = $item['groupe_nom'] ?: __('Sans groupe');
            $parGroupeMap[$gid] ??= [
                'groupe_id' => $item['groupe_id'] ?? null,
                'groupe_nom' => $gNom,
                'total_apprenants' => 0,
                'presents_count' => 0,
                'ok_presents_count' => 0,
                'conformite_pct' => null,
                'grands_problemes_count' => 0,
                'sans_tache_30min_count' => 0,
                'transition_count' => 0,
                'absents_count' => 0,
                'parcours_counts' => ['N1' => 0, 'N2' => 0, 'N3' => 0, 'AUTRE' => 0],
            ];
            $parGroupeMap[$gid]['total_apprenants']++;

            if (!empty($item['est_absent_aujourdhui'])) {
                $absents[] = $item;
                $parGroupeMap[$gid]['absents_count']++;
                continue;
            }

            $presentsCount++;
            $parGroupeMap[$gid]['presents_count']++;

            $count = (int) $item['in_progress_count'];
            $regularCount = (int) ($item['regular_in_progress_count'] ?? $count);
            $hasRemediation = (bool) ($item['has_remediation'] ?? false);
            $minutes = (int) ($item['sans_tache_minutes'] ?? 0);

            $isGrandProbleme = $regularCount > 1
                || $hasRemediation
                || ($count === 0 && $minutes > self::SEUIL_GRAND_PROBLEME_SANS_TACHE_MINUTES);

            if ($isGrandProbleme) {
                $grandsProblemes[] = $item;
                $parGroupeMap[$gid]['grands_problemes_count']++;
                continue;
            }

            if ($count === 0 && $minutes >= self::SEUIL_SANS_TACHE_MINUTES) {
                $sansTache30[] = $item;
                $parGroupeMap[$gid]['sans_tache_30min_count']++;
                continue;
            }

            if ($count === 0) {
                $transition[] = $item;
                $parGroupeMap[$gid]['transition_count']++;
                continue;
            }

            // Présent avec exactement 1 tâche IN_PROGRESS et hors grands problèmes
            $okPresentsCount++;
            $parGroupeMap[$gid]['ok_presents_count']++;

            $task = $item['in_progress_taches'][0] ?? [];
            $code = $task['parcours_code'] ?? 'AUTRE';
            if (!array_key_exists($code, $parcoursCounts)) {
                $code = 'AUTRE';
            }
            $parcoursCounts[$code]++;
            $parGroupeMap[$gid]['parcours_counts'][$code]++;

            $taskKey = ($task['tache_id'] ?? ('titre:' . ($task['titre'] ?? 'Tâche'))) . ':' . ($task['projet_id'] ?? 0);
            $enCoursByLevel[$code][$taskKey] ??= [
                'tache_id' => $task['tache_id'] ?? null,
                'tache_titre' => $task['titre'] ?? 'Tâche',
                'projet_id' => $task['projet_id'] ?? null,
                'projet_titre' => $task['projet_titre'] ?? '-',
                'groupe_ids' => [],
                'affectation_projet_ids' => [],
                'tuto_url' => $task['tuto_url'] ?? null,
                'parcours_code' => $code,
                'parcours_label' => $task['parcours_label'] ?? $this->parcoursMeta($code)['label'],
                'is_live_coding_prototype' => (bool) ($task['is_live_coding_prototype'] ?? false),
                'apprenants' => [],
            ];
            if (!empty($task['groupe_id'])) {
                $enCoursByLevel[$code][$taskKey]['groupe_ids'][(int) $task['groupe_id']] = true;
            }
            if (!empty($task['affectation_projet_id'])) {
                $enCoursByLevel[$code][$taskKey]['affectation_projet_ids'][(int) $task['affectation_projet_id']] = true;
            }
            $enCoursByLevel[$code][$taskKey]['apprenants'][] = $item;
        }

        usort($grandsProblemes, static function (array $a, array $b): int {
            $rank = static function (array $i): int {
                if (!empty($i['has_remediation'])) {
                    return 0;
                }
                if ((int) $i['in_progress_count'] > 1) {
                    return 1;
                }
                return 2;
            };

            return [$rank($a), -$a['sans_tache_minutes'], -$a['in_progress_count'], mb_strtolower($a['apprenant_nom'])]
                <=> [$rank($b), -$b['sans_tache_minutes'], -$b['in_progress_count'], mb_strtolower($b['apprenant_nom'])];
        });

        usort($sansTache30, static fn (array $a, array $b): int => [-$a['sans_tache_minutes'], mb_strtolower($a['apprenant_nom'])] <=> [-$b['sans_tache_minutes'], mb_strtolower($b['apprenant_nom'])]);
        usort($transition, static fn (array $a, array $b): int => [-$a['sans_tache_minutes'], mb_strtolower($a['apprenant_nom'])] <=> [-$b['sans_tache_minutes'], mb_strtolower($b['apprenant_nom'])]);
        usort($absents, static fn (array $a, array $b): int => mb_strtolower($a['apprenant_nom']) <=> mb_strtolower($b['apprenant_nom']));

        $enCoursParNiveau = [];
        foreach (['N1', 'N2', 'N3', 'AUTRE'] as $levelCode) {
            if (empty($enCoursByLevel[$levelCode])) {
                continue;
            }
            $meta = $this->parcoursMeta($levelCode);
            $taches = [];
            $levelApprenantsCount = 0;

            foreach ($enCoursByLevel[$levelCode] as $tacheGroup) {
                usort($tacheGroup['apprenants'], static fn (array $a, array $b): int => mb_strtolower($a['apprenant_nom']) <=> mb_strtolower($b['apprenant_nom']));
                $cnt = count($tacheGroup['apprenants']);
                $levelApprenantsCount += $cnt;
                $gIds = array_keys($tacheGroup['groupe_ids']);
                $affIds = array_keys($tacheGroup['affectation_projet_ids']);

                $taches[] = [
                    'tache_id' => $tacheGroup['tache_id'],
                    'tache_titre' => $tacheGroup['tache_titre'],
                    'projet_id' => $tacheGroup['projet_id'],
                    'projet_titre' => $tacheGroup['projet_titre'],
                    'groupe_id' => count($gIds) === 1 ? (int) $gIds[0] : null,
                    'affectation_projet_id' => count($affIds) === 1 ? (int) $affIds[0] : null,
                    'tuto_url' => $tacheGroup['tuto_url'],
                    'parcours_code' => $levelCode,
                    'parcours_label' => $tacheGroup['parcours_label'],
                    'is_live_coding_prototype' => $tacheGroup['is_live_coding_prototype'],
                    'apprenants_count' => $cnt,
                    'pct_presents' => $presentsCount > 0 ? (int) round(($cnt / $presentsCount) * 100) : 0,
                    'apprenants' => $tacheGroup['apprenants'],
                ];
            }

            usort($taches, static fn (array $a, array $b): int => [-$a['apprenants_count'], mb_strtolower($a['tache_titre'])] <=> [-$b['apprenants_count'], mb_strtolower($b['tache_titre'])]);

            $enCoursParNiveau[] = [
                'code' => $levelCode,
                'label' => $meta['label'],
                'color_bg' => $meta['color_bg'],
                'apprenants_count' => $levelApprenantsCount,
                'taches' => $taches,
            ];
        }

        $parGroupe = array_values(array_map(static function (array $g): array {
            $g['conformite_pct'] = $g['presents_count'] > 0
                ? (int) round(($g['ok_presents_count'] / $g['presents_count']) * 100)
                : null;

            return $g;
        }, $parGroupeMap));

        usort($parGroupe, static fn (array $a, array $b): int => [
            -$a['grands_problemes_count'],
            -$a['sans_tache_30min_count'],
            mb_strtolower($a['groupe_nom']),
        ] <=> [
            -$b['grands_problemes_count'],
            -$b['sans_tache_30min_count'],
            mb_strtolower($b['groupe_nom']),
        ]);

        return [
            'presents_count' => $presentsCount,
            'conformite_pct' => $presentsCount > 0 ? (int) round(($okPresentsCount / $presentsCount) * 100) : null,
            'parcours_counts' => $parcoursCounts,
            'grands_problemes_count' => count($grandsProblemes),
            'sans_tache_30min_count' => count($sansTache30),
            'transition_count' => count($transition),
            'groups' => [
                'grands_problemes' => $grandsProblemes,
                'sans_tache_30min' => $sansTache30,
                'en_cours_par_niveau' => $enCoursParNiveau,
                'transition_moins_30min' => $transition,
                'absents' => $absents,
                'par_groupe' => $parGroupe,
            ],
        ];
    }
}
