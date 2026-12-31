<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Trait dédié au suivi d'accompagnement (`suivi_accompagnements`) sur les tâches :
 * - Ouverture / réactivation lors du passage à BESOIN_AIDE (sans clôture sur retour IN_PROGRESS / PAUSED).
 * - Clôture sur validation (APPROVED / VALIDEE / VALIDE_INTERMEDIAIRE) ou via marquerAccompagnementTraite().
 */
trait RealisationTacheRemediationTrait
{
    protected function getSuiviAccompagnementTable(): ?string
    {
        if (Schema::hasTable('suivi_accompagnements')) {
            return 'suivi_accompagnements';
        }
        if (Schema::hasTable('remediations')) {
            return 'remediations';
        }

        return null;
    }

    /**
     * Synchronise le suivi d'accompagnement suite à la mise à jour d'une tâche.
     */
    protected function synchroniserRemediationApresUpdate(RealisationTache $realisationTache, ?string $customDiagnostic = null): void
    {
        $table = $this->getSuiviAccompagnementTable();
        if (!$table) {
            return;
        }

        $nouvelEtat = EtatRealisationTache::with('workflowTache')->find($realisationTache->etat_realisation_tache_id);
        $wfCode = optional($nouvelEtat?->workflowTache)->code;
        $hasEstTraite = Schema::hasColumn($table, 'est_traite');
        $hasTraiteLe = Schema::hasColumn($table, 'traite_le');

        if (in_array($wfCode, WorkflowTacheEnum::validatedValues(), true)) {
            $update = [
                'est_resolu' => 1,
                'updated_at' => now(),
            ];
            if ($hasEstTraite) {
                $update['est_traite'] = 1;
            }
            if ($hasTraiteLe) {
                $update['traite_le'] = now();
            }

            $query = DB::table($table)->where('realisation_tache_id', $realisationTache->id);
            if ($hasEstTraite) {
                $query->where('est_traite', 0);
            } else {
                $query->where('est_resolu', 0);
            }
            $query->update($update);
        } elseif ($wfCode === WorkflowTacheEnum::BESOIN_AIDE->value) {
            $resolvedDiagnostic = $customDiagnostic ?: $this->resolveCausePourSuivi($realisationTache);
            $existsSuivi = DB::table($table)
                ->where('realisation_tache_id', $realisationTache->id)
                ->exists();

            if (!$existsSuivi) {
                $formateurId = $realisationTache->realisationProjet?->affectationProjet?->projet?->formateur_id
                    ?? $nouvelEtat?->formateur_id
                    ?? 1;

                $payload = [
                    'realisation_tache_id' => $realisationTache->id,
                    'formateur_id' => $formateurId,
                    'type_remediation' => 'INDIVIDUELLE',
                    'diagnostic' => $resolvedDiagnostic,
                    'est_resolu' => 0,
                    'reference' => 'SUIVI_' . $realisationTache->id . '_' . date('Ymd') . '_' . uniqid(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($hasEstTraite) {
                    $payload['est_traite'] = 0;
                }
                if ($hasTraiteLe) {
                    $payload['traite_le'] = null;
                }

                DB::table($table)->insert($payload);
            } else {
                $update = [
                    'est_resolu' => 0,
                    'updated_at' => now(),
                ];
                if ($customDiagnostic) {
                    $update['diagnostic'] = $customDiagnostic;
                }
                if ($hasEstTraite) {
                    $update['est_traite'] = 0;
                }
                if ($hasTraiteLe) {
                    $update['traite_le'] = null;
                }

                $query = DB::table($table)->where('realisation_tache_id', $realisationTache->id);
                if ($customDiagnostic) {
                    $query->update($update);
                } else {
                    if ($hasEstTraite) {
                        $query->where(fn ($q) => $q->where('est_traite', 1)->orWhere('est_resolu', 1));
                    } else {
                        $query->where('est_resolu', 1);
                    }
                    $query->update($update);
                }
            }
        }
        // Ne jamais clôturer `est_traite` lors d'un retour vers IN_PROGRESS, PAUSED ou ABSENT.
    }

    /**
     * Détermine une description explicite de la cause d'entrée en suivi d'accompagnement.
     */
    protected function resolveCausePourSuivi(RealisationTache $realisationTache): string
    {
        $histText = HistoriqueRealisationTache::query()
            ->where('realisation_tache_id', $realisationTache->id)
            ->orderByDesc('dateModification')
            ->orderByDesc('id')
            ->limit(15)
            ->pluck('changement')
            ->implode(' ');

        if (str_contains($histText, '[Auto post-Validation Live Coding]')) {
            return __('Dépassement du délai après validation du Live Coding collectif sans passage à l’étape suivante.');
        }
        if (str_contains($histText, '[Demande Apprenant]')) {
            return __('Demande d’aide volontaire déclenchée par l’apprenant depuis son tableau de bord.');
        }
        if (str_contains(mb_strtolower($histText), 'absent')) {
            return __('Passage automatique à Besoin d’aide suite à une absence en séance.');
        }

        return __('Accompagnement requis suite au passage à l’état Besoin d’aide.');
    }

    /**
     * Vérifie si une tâche possède un suivi d'accompagnement encore ouvert.
     */
    public function verifierSiTacheEnRemediationAvantAbsence(RealisationTache $realisationTache): bool
    {
        $table = $this->getSuiviAccompagnementTable();
        $etaitEnSuivi = false;

        if ($table) {
            $hasEstTraite = Schema::hasColumn($table, 'est_traite');
            $etaitEnSuivi = DB::table($table)
                ->where('realisation_tache_id', $realisationTache->id)
                ->where($hasEstTraite ? 'est_traite' : 'est_resolu', 0)
                ->exists();
        }

        if (!$etaitEnSuivi) {
            $dernierChangement = HistoriqueRealisationTache::where('realisation_tache_id', $realisationTache->id)
                ->where('changement', 'like', '%État%')
                ->where('changement', 'not like', '%Absent%')
                ->latest('id')
                ->first();

            if ($dernierChangement) {
                $chg = mb_strtolower($dernierChangement->changement);
                $etaitEnSuivi = str_contains($chg, "besoin d'aide")
                    || str_contains($chg, 'besoin_aide')
                    || str_contains($chg, 'remédiation')
                    || str_contains($chg, 'remediation');
            }
        }

        return $etaitEnSuivi;
    }
}
