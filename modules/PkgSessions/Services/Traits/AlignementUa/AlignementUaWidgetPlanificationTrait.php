<?php

namespace Modules\PkgSessions\Services\Traits\AlignementUa;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgSessions\Models\SessionFormation;

trait AlignementUaWidgetPlanificationTrait
{
    /**
     * Calcule le KPI IND-108 (Couverture de Planification des UA / TCP-UA) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetPlanificationUaKpi(array $scope = []): array
    {
        $detail = $this->getWidgetPlanificationUaDetail($scope, true);
        if (($detail['etat_donnee'] ?? '') !== 'DISPONIBLE') {
            return [
                'etat' => $detail['etat_donnee'] ?? 'AUCUN_ENREGISTREMENT',
                'message_etat' => $detail['message_etat'] ?? __('Aucune unité d\'apprentissage ou filière trouvée.'),
                'data' => [],
            ];
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'tcp_ua_macro' => $detail['tcp_ua_macro'],
                'tcp_ua_macro_formate' => $detail['tcp_ua_macro_formate'],
                'total_couvertes' => $detail['total_couvertes'],
                'total_attendues' => $detail['total_attendues'],
                'total_manquantes' => $detail['total_manquantes'],
                'total_sessions' => $detail['total_sessions'],
                'sample_size' => $detail['total_attendues'],
            ],
        ];
    }

    /**
     * Analyse détaillée IND-108 (matrice UA planifiées vs non planifiées par filière).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetPlanificationUaDetail(array $filters = [], bool $isAnonymized = false): array
    {
        if (!Schema::hasTable('unite_apprentissages') || !Schema::hasTable('alignement_uas')) {
            return [
                'etat_donnee' => 'NON_CALCULABLE',
                'message_etat' => __('Tables des unités d\'apprentissage ou d\'alignement absentes.'),
                'filieres_benchmark' => [],
                'matrice_uas' => [],
            ];
        }

        $filiereIds = [];
        if (!empty($filters['filiere_id'])) {
            $filiereIds = [(int) $filters['filiere_id']];
        } elseif (!empty($filters['groupe_id'])) {
            $gid = Groupe::find((int) $filters['groupe_id'])?->filiere_id;
            if ($gid) {
                $filiereIds = [(int) $gid];
            }
        } elseif (!empty($filters['groupe_ids'])) {
            $filiereIds = Groupe::whereIn('id', array_map('intval', $filters['groupe_ids']))
                ->pluck('filiere_id')->filter()->unique()->map(fn ($id) => (int) $id)->values()->all();
        } elseif (!empty($filters['projet_id'])) {
            $pid = Projet::find((int) $filters['projet_id'])?->filiere_id;
            if ($pid) {
                $filiereIds = [(int) $pid];
            }
        }

        $filieresQuery = Filiere::query()->orderBy('nom');
        if (!empty($filiereIds)) {
            $filieresQuery->whereIn('id', $filiereIds);
        }
        $filieres = $filieresQuery->get();

        if ($filieres->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune filière trouvée sur ce périmètre.'),
                'filieres_benchmark' => [],
                'matrice_uas' => [],
            ];
        }

        $totalAttendues = 0;
        $totalCouvertes = 0;
        $totalSessions = 0;
        $filieresBenchmark = [];

        foreach ($filieres as $f) {
            $uasFiliere = DB::table('unite_apprentissages as ua')
                ->join('micro_competences as mc', 'mc.id', '=', 'ua.micro_competence_id')
                ->join('competences as c', 'c.id', '=', 'mc.competence_id')
                ->join('modules as m', 'm.id', '=', 'c.module_id')
                ->where('m.filiere_id', $f->id)
                ->count('ua.id');

            $couvertesFiliere = DB::table('alignement_uas as au')
                ->join('session_formations as sf', 'sf.id', '=', 'au.session_formation_id')
                ->where('sf.filiere_id', $f->id)
                ->distinct()
                ->count('au.unite_apprentissage_id');

            $nbSessionsF = SessionFormation::where('filiere_id', $f->id)->count();
            $taux = $uasFiliere > 0 ? round(($couvertesFiliere / $uasFiliere) * 100, 1) : null;

            $totalAttendues += $uasFiliere;
            $totalCouvertes += $couvertesFiliere;
            $totalSessions += $nbSessionsF;

            $filieresBenchmark[] = [
                'filiere_id' => $f->id,
                'filiere_code' => $f->code ?? ('F' . $f->id),
                'filiere_nom' => $f->nom,
                'total_uas' => $uasFiliere,
                'couvertes_uas' => $couvertesFiliere,
                'manquantes_uas' => max(0, $uasFiliere - $couvertesFiliere),
                'nb_sessions' => $nbSessionsF,
                'tcp_ua' => $taux,
                'tcp_ua_formate' => $taux !== null ? "{$taux}%" : '--',
            ];
        }

        if ($totalAttendues === 0) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune unité d\'apprentissage rattachée aux modules des filières filtrées.'),
                'filieres_benchmark' => $filieresBenchmark,
                'matrice_uas' => [],
            ];
        }

        $macroRate = round(($totalCouvertes / $totalAttendues) * 100, 1);
        $targetFiliereIds = $filieres->pluck('id')->all();

        $alignedIds = DB::table('alignement_uas as au')
            ->join('session_formations as sf', 'sf.id', '=', 'au.session_formation_id')
            ->whereIn('sf.filiere_id', $targetFiliereIds)
            ->pluck('au.unite_apprentissage_id')
            ->flip()
            ->all();

        $matriceUas = DB::table('unite_apprentissages as ua')
            ->join('micro_competences as mc', 'mc.id', '=', 'ua.micro_competence_id')
            ->join('competences as c', 'c.id', '=', 'mc.competence_id')
            ->join('modules as m', 'm.id', '=', 'c.module_id')
            ->whereIn('m.filiere_id', $targetFiliereIds)
            ->select(['ua.id', 'ua.code', 'ua.nom', 'c.code as comp_code', 'm.code as module_code'])
            ->orderBy('m.code')
            ->orderBy('c.code')
            ->orderBy('ua.ordre')
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'code' => $u->code,
                'nom' => $u->nom,
                'comp_code' => $u->comp_code,
                'module_code' => $u->module_code,
                'est_couverte' => isset($alignedIds[$u->id]),
            ])
            ->all();

        return [
            'etat_donnee' => 'DISPONIBLE',
            'tcp_ua_macro' => $macroRate,
            'tcp_ua_macro_formate' => "{$macroRate}%",
            'total_attendues' => $totalAttendues,
            'total_couvertes' => $totalCouvertes,
            'total_manquantes' => max(0, $totalAttendues - $totalCouvertes),
            'total_sessions' => $totalSessions,
            'filieres_benchmark' => $filieresBenchmark,
            'matrice_uas' => $matriceUas,
            'is_anonymized' => $isAnonymized,
        ];
    }
}
