<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Trait dédié aux lectures et transitions rapides Apprenant du widget W-06 (`remediation-blocage`)
 * et du widget Live Coding Tutoriel (`live-coding-tutoriel`).
 */
trait RealisationTacheWidgetApprenantTrait
{
    public const ETATS_APPRENANT_W06_AUTORISES = ['IN_PROGRESS', 'PAUSED', 'TODO'];
    public const ETATS_APPRENANT_LIVE_CODING_AUTORISES = ['IN_LIVE_CODING', 'A_VALIDER_LIVE_CODING'];
    public const ETATS_APPRENANT_WIDGET_AUTORISES = ['IN_PROGRESS', 'PAUSED', 'TODO', 'IN_LIVE_CODING', 'A_VALIDER_LIVE_CODING'];

    /**
     * Retourne uniquement les tâches BESOIN_AIDE / EN_REMEDIATION non traitées
     * et les suivis d'accompagnement encore ouverts (`est_traite = 0`) d'un apprenant.
     * Exclut strictement les tâches déjà traitées (`est_traite = 1` sans suivi ouvert),
     * les tâches ordinaires et les tâches validées.
     *
     * @param array<string, mixed> $scopeFilters
     * @return array{total: int, besoin_aide_count: int, suivi_ouvert_count: int, items: array<int, array<string, mixed>>}
     */
    public function getBesoinAideEtRemediationsPourApprenant(int $apprenantId, array $scopeFilters = []): array
    {
        $suiviTable = $this->getSuiviAccompagnementTable();
        $openSuiviRtIds = [];
        $anySuiviRtIds = [];
        $diagnosticByRtId = [];

        if ($suiviTable) {
            $flagCol = Schema::hasColumn($suiviTable, 'est_traite') ? 'est_traite' : 'est_resolu';
            $hasDiagnostic = Schema::hasColumn($suiviTable, 'diagnostic');

            $apprenantRtIds = DB::table('realisation_taches as rt')
                ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->where('rp.apprenant_id', $apprenantId)
                ->pluck('rt.id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            if (!empty($apprenantRtIds)) {
                $suiviRows = DB::table($suiviTable)
                    ->whereIn('realisation_tache_id', $apprenantRtIds)
                    ->select('realisation_tache_id', DB::raw("MIN({$flagCol}) as min_flag"))
                    ->groupBy('realisation_tache_id')
                    ->get();

                foreach ($suiviRows as $row) {
                    $rtId = (int) $row->realisation_tache_id;
                    $anySuiviRtIds[] = $rtId;
                    if ((int) $row->min_flag === 0) {
                        $openSuiviRtIds[] = $rtId;
                    }
                }

                if ($hasDiagnostic && !empty($openSuiviRtIds)) {
                    $diagRows = DB::table($suiviTable)
                        ->whereIn('realisation_tache_id', $openSuiviRtIds)
                        ->where($flagCol, 0)
                        ->whereNotNull('diagnostic')
                        ->orderByDesc('id')
                        ->get(['realisation_tache_id', 'diagnostic']);

                    foreach ($diagRows as $diagRow) {
                        $rtId = (int) $diagRow->realisation_tache_id;
                        if (!isset($diagnosticByRtId[$rtId])) {
                            $diagnosticByRtId[$rtId] = trim((string) $diagRow->diagnostic);
                        }
                    }
                }
            }
        }

        $query = RealisationTache::query()
            ->with([
                'tache',
                'etatRealisationTache.workflowTache',
                'realisationProjet.affectationProjet.projet',
                'historiqueRealisationTaches' => static fn ($q) => $q->latest('dateModification')->latest('id'),
            ])
            ->whereHas('realisationProjet', static fn ($q) => $q->where('apprenant_id', $apprenantId))
            ->where(static function ($q) use ($openSuiviRtIds, $anySuiviRtIds) {
                if (!empty($openSuiviRtIds)) {
                    $q->whereIn('id', $openSuiviRtIds)
                        ->orWhere(static function ($sub) use ($anySuiviRtIds) {
                            $sub->whereHas('etatRealisationTache.workflowTache', static fn ($wf) => $wf->whereIn('code', ['BESOIN_AIDE', 'EN_REMEDIATION']))
                                ->when(!empty($anySuiviRtIds), static fn ($q2) => $q2->whereNotIn('id', $anySuiviRtIds));
                        });
                } else {
                    $q->whereHas('etatRealisationTache.workflowTache', static fn ($wf) => $wf->whereIn('code', ['BESOIN_AIDE', 'EN_REMEDIATION']))
                        ->when(!empty($anySuiviRtIds), static fn ($q2) => $q2->whereNotIn('id', $anySuiviRtIds));
                }
            })
            ->where(static function ($q) {
                $q->whereNull('etat_realisation_tache_id')
                    ->orWhereHas('etatRealisationTache.workflowTache', static fn ($wf) => $wf->whereNotIn('code', ['APPROVED', 'VALIDE_INTERMEDIAIRE']));
            });

        if (!empty($scopeFilters['projet_ids'])) {
            $query->whereHas('realisationProjet.affectationProjet', static fn ($q) => $q->whereIn('projet_id', $scopeFilters['projet_ids']));
        }

        $records = $query->orderByDesc('updated_at')->orderByDesc('id')->get();
        $openSuiviMap = array_flip($openSuiviRtIds);
        $besoinAideCount = 0;
        $suiviOuvertCount = 0;
        $items = [];

        foreach ($records as $rt) {
            $etatCode = optional($rt->etatRealisationTache?->workflowTache)->code;
            $isBesoinAide = in_array($etatCode, ['BESOIN_AIDE', 'EN_REMEDIATION'], true);
            $hasOpenSuivi = isset($openSuiviMap[(int) $rt->id]);

            if ($isBesoinAide) {
                $besoinAideCount++;
            } else {
                $suiviOuvertCount++;
            }

            $historiesText = $rt->historiqueRealisationTaches
                ->take(3)
                ->pluck('changement')
                ->implode(' ');

            if (Str::contains($historiesText, self::HISTORIQUE_TAG_AUTO_POST_LC)) {
                $source = 'Auto post-Validation Live Coding';
            } elseif (Str::contains($historiesText, self::HISTORIQUE_TAG_DEMANDE_APPRENANT)) {
                $source = 'Demande Apprenant';
            } else {
                $source = 'Accompagnement Formateur';
            }

            $items[] = [
                'realisation_tache_id' => (int) $rt->id,
                'tache_id' => (int) $rt->tache_id,
                'affectation_projet_id' => $rt->realisationProjet?->affectation_projet_id
                    ? (int) $rt->realisationProjet->affectation_projet_id
                    : null,
                'tache_ordre' => $rt->tache?->ordre !== null ? (int) $rt->tache->ordre : null,
                'tache_titre' => (string) ($rt->tache?->titre ?? 'Tâche'),
                'projet_titre' => (string) ($rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-'),
                'etat_code' => $etatCode,
                'etat_nom' => (string) ($rt->etatRealisationTache?->nom ?? $etatCode ?? ''),
                'is_etat_besoin_aide' => $isBesoinAide,
                'has_open_suivi' => $hasOpenSuivi,
                'source' => $source,
                'diagnostic' => $diagnosticByRtId[(int) $rt->id] ?? null,
                'updated_ts' => $rt->updated_at ? $rt->updated_at->timestamp : 0,
            ];
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['is_etat_besoin_aide'] !== $b['is_etat_besoin_aide']) {
                return $a['is_etat_besoin_aide'] ? -1 : 1;
            }
            $orderA = $a['tache_ordre'] ?? PHP_INT_MAX;
            $orderB = $b['tache_ordre'] ?? PHP_INT_MAX;
            if ($orderA !== $orderB) {
                return $orderA <=> $orderB;
            }
            if ($a['updated_ts'] !== $b['updated_ts']) {
                return $b['updated_ts'] <=> $a['updated_ts'];
            }

            return $b['realisation_tache_id'] <=> $a['realisation_tache_id'];
        });

        return [
            'total' => count($items),
            'besoin_aide_count' => $besoinAideCount,
            'suivi_ouvert_count' => $suiviOuvertCount,
            'items' => $items,
        ];
    }

    /**
     * Permet à l'apprenant (ou formateur/admin) de basculer une tâche depuis les widgets
     * vers IN_PROGRESS, PAUSED, TODO (W-06) ou IN_LIVE_CODING, A_VALIDER_LIVE_CODING (Live Coding Tutoriel).
     *
     * @throws AuthorizationException|BlException
     */
    public function changerEtatDepuisWidget(int $realisationTacheId, string $targetCode, $user): RealisationTache
    {
        $code = strtoupper(trim($targetCode));
        if (!in_array($code, self::ETATS_APPRENANT_WIDGET_AUTORISES, true)) {
            throw new BlException(__('Transition non autorisée depuis le tableau de bord (:code).', ['code' => $code]));
        }

        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, false);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if (in_array($currentCode, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
            throw new BlException(__('Impossible de modifier une tâche déjà validée.'));
        }
        if ($currentCode === $code) {
            return $rt;
        }

        if ($code === 'IN_LIVE_CODING') {
            if ($currentCode !== 'READY_FOR_LIVE_CODING' && !$rt->is_live_coding) {
                throw new BlException(__("La tâche doit être à l'état Prêt pour Live Coding pour démarrer."));
            }
            if ($currentCode !== 'READY_FOR_LIVE_CODING') {
                throw new BlException(__("La tâche doit être en attente de démarrage (Prêt pour Live Coding)."));
            }
        } elseif ($code === 'A_VALIDER_LIVE_CODING') {
            if ($currentCode !== 'IN_LIVE_CODING') {
                throw new BlException(__("La tâche doit être en état En Live Coding pour être marquée terminée."));
            }
        }

        $etatCible = $this->resolveEtatByWorkflowCode($rt, $code);
        $payload = ['etat_realisation_tache_id' => $etatCible->id];
        if ($code === 'IN_PROGRESS' && is_null($rt->dateDebut)) {
            $payload['dateDebut'] = now();
        }
        if ($code === 'IN_LIVE_CODING' && !$rt->is_live_coding) {
            $payload['is_live_coding'] = true;
        }

        $this->update($rt->id, $payload);

        $changement = match ($code) {
            'IN_PROGRESS' => "[Action rapide Widget] Passage à En cours depuis Besoin d'aide & Blocages.",
            'PAUSED' => "[Action rapide Widget] Passage à En pause depuis Besoin d'aide & Blocages.",
            'TODO' => "[Action rapide Widget] Passage à À faire depuis Besoin d'aide & Blocages.",
            'IN_LIVE_CODING' => '[Live Coding Tutoriel] Démarrage du Live Coding (En Live Coding) par le présentateur.',
            'A_VALIDER_LIVE_CODING' => '[Live Coding Tutoriel] Fin de présentation (À valider Live coding) par le présentateur.',
            default => "[Action rapide Widget] Passage à {$code}.",
        };

        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now(),
            'changement' => $changement,
            'user_id' => $user?->id,
            'isFeedback' => false,
        ]);

        TacheAffectationService::flushWidgetMemoCache();

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }
}
