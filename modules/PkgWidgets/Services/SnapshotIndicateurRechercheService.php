<?php

namespace Modules\PkgWidgets\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;
use Modules\PkgWidgets\Models\SnapshotIndicateurRecherche;
use Modules\PkgWidgets\Services\Base\BaseSnapshotIndicateurRechercheService;
use Modules\PkgWidgets\Widgets\Recherche\AbstractRechercheWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;

/**
 * Service métier SnapshotIndicateurRecherche (`Hist-N3` séries datées & `Hist-N4` règles figées).
 */
class SnapshotIndicateurRechercheService extends BaseSnapshotIndicateurRechercheService
{
    /**
     * Capture et persiste de manière idempotente les instantanés `Hist-N3`/`Hist-N4`.
     *
     * @return Collection<int, SnapshotIndicateurRecherche>
     */
    public function capturerPourContexte(
        WidgetFilterContext $context,
        string $periodeLabel,
        User $user,
        ?string $codeIndicateur = null
    ): Collection {
        $periode = trim($periodeLabel) !== '' ? trim($periodeLabel) : now()->format('Y-m');
        $anneeId = app(AnneeFormationService::class)->getCurrentAnneeFormation()?->id;
        $captured = collect();

        foreach (WidgetRegistry::all() as $widget) {
            if (!$widget instanceof AbstractRechercheWidget) {
                continue;
            }

            $code = $widget->codeIndicateur();
            if ($codeIndicateur !== null && $codeIndicateur !== '' && $code !== $codeIndicateur) {
                continue;
            }

            $widget->setFilterContext($context);
            try {
                $result = $widget->getData($user);
            } finally {
                $widget->setFilterContext(null);
            }
            $payload = $result->payload;

            $valeur = null;
            if (array_key_exists('display', $payload)) {
                $valeur = (string) $payload['display'];
            } elseif (array_key_exists('count', $payload)) {
                $valeur = (string) $payload['count'];
            }

            $sampleSize = isset($payload['sample_size'])
                ? (int) $payload['sample_size']
                : (isset($payload['total']) ? (int) $payload['total'] : null);

            $reference = sprintf(
                'SNAP-%s-%s-F%d-G%d-P%d',
                Str::upper($code),
                Str::slug($periode) ?: now()->format('Y-m'),
                $context->filiereId ?? 0,
                $context->groupeId ?? 0,
                $context->projetId ?? 0
            );

            $snapshot = SnapshotIndicateurRecherche::updateOrCreate(
                ['reference' => $reference],
                [
                    'code_indicateur' => $code,
                    'widget_reference' => $widget->key(),
                    'periode_label' => $periode,
                    'date_capture' => now(),
                    'valeur_calculee' => $valeur,
                    'donnees_detail_json' => [
                        'display' => $payload['display'] ?? null,
                        'note' => $payload['note'] ?? null,
                        'highlight' => $payload['highlight'] ?? null,
                        'sample_size' => $sampleSize,
                        'message_etat' => $result->messageEtat,
                    ],
                    'taille_echantillon' => $sampleSize,
                    'regle_appliquee' => $this->resolveRegleAppliquee($code, $context->projetId),
                    'etat_donnee' => $result->etat->value,
                    'annee_formation_id' => $anneeId,
                    'filiere_id' => $context->filiereId,
                    'groupe_id' => $context->groupeId,
                    'projet_id' => $context->projetId,
                ]
            );

            $captured->push($snapshot);
        }

        return $captured;
    }

    /**
     * Retourne l'historique daté `Hist-N3`/`Hist-N4` d'un indicateur sur un périmètre donné.
     *
     * @return Collection<int, SnapshotIndicateurRecherche>
     */
    public function getHistoriqueSerie(
        string $codeIndicateur,
        ?int $filiereId = null,
        ?int $groupeId = null,
        ?int $projetId = null,
        int $limit = 12
    ): Collection {
        $query = SnapshotIndicateurRecherche::query()
            ->with(['filiere', 'groupe', 'projet'])
            ->where('code_indicateur', $codeIndicateur);

        if ($filiereId !== null) {
            $query->where('filiere_id', $filiereId);
        }
        if ($groupeId !== null) {
            $query->where('groupe_id', $groupeId);
        }
        if ($projetId !== null) {
            $query->where('projet_id', $projetId);
        }

        return $query->orderByDesc('date_capture')->limit($limit)->get();
    }

    /**
     * Capture mensuelle automatique (global + par filière active) pour le scheduler Laravel.
     */
    public function capturerMensuelAutomatique(?string $periodeLabel = null): int
    {
        $periode = $periodeLabel && trim($periodeLabel) !== ''
            ? trim($periodeLabel)
            : now()->format('Y-m');

        $systemUser = User::role(['root', Role::ADMIN_ROLE, Role::CHERCHEUR_ROLE])->first();
        if (!$systemUser instanceof User) {
            return 0;
        }

        $total = 0;
        $globalContext = WidgetFilterContext::fromRequest($systemUser, []);
        $total += $this->capturerPourContexte($globalContext, $periode, $systemUser)->count();

        foreach (Filiere::query()->pluck('id') as $filiereId) {
            $filiereContext = WidgetFilterContext::fromRequest($systemUser, ['filiere_id' => (int) $filiereId]);
            $total += $this->capturerPourContexte($filiereContext, $periode, $systemUser)->count();
        }

        return $total;
    }

    /**
     * Fige les seuils et paramètres didactiques actifs à la date de capture (`Hist-N4`).
     */
    protected function resolveRegleAppliquee(string $codeIndicateur, ?int $projetId = null): string
    {
        $param = app(ParametrePedagogiqueService::class);

        $rules = match ($codeIndicateur) {
            'IND-100' => [
                'formule' => 'Moyenne(date_1ere_soumission - date_lancement_officiel)',
                'seuil_optimal_groupe_min' => $param->getSeuilAmorcageOptimalGroupeMinutes($projetId),
                'seuil_apprenant_min' => $param->getSeuilAmorcageApprenantMinutes($projetId),
            ],
            'IND-101' => [
                'formule' => 'Nb_valides_1er_essai / Nb_evalues * 100',
                'seuil_excellence_pct' => $param->getSeuilGatingExcellencePourcentage($projetId),
                'seuil_vigilance_pct' => $param->getSeuilGatingVigilancePourcentage($projetId),
            ],
            'IND-102' => [
                'formule' => 'Total_revisions / Total_taches_realisees',
                'seuil_optimal' => $param->getSeuilRevisionOptimal($projetId),
                'seuil_alerte' => $param->getSeuilRevisionAlerte($projetId),
            ],
            'IND-103' => [
                'formule' => 'Somme(actes_administratifs * temps_predetermine) / nb_semaines',
                'seuil_optimal_h' => $param->getSeuilChargeOptimalHeures($projetId),
                'plafond_h' => $param->getPlafondChargeLogistiqueHeures($projetId),
                'seuil_alerte_h' => $param->getSeuilChargeAlerteHeures($projetId),
            ],
            'IND-104' => [
                'formule' => 'Moyenne(attente_file_FIFO_N2_minutes)',
                'seuil_fluide_min' => $param->getFileSeuilFluideMinutes($projetId),
                'seuil_vigilance_min' => $param->getFileSeuilVigilanceMinutes($projetId),
                'seuil_saturation_count' => $param->getFileSeuilSaturationCount($projetId),
            ],
            'IND-105' => [
                'formule' => 'Taux_autonomie_initiale & Taux_resolution_remediations',
                'seuil_blocage_min' => $param->getSeuilBlocagePostLiveCodingMinutes($projetId),
            ],
            'IND-106' => [
                'formule' => 'Nb_realisation_projets_DONE / Nb_realisation_projets_total * 100',
                'seuil_optimal_pct' => 80.0,
            ],
            'IND-107' => [
                'formule' => 'Validations_micro_competences_DONE / (Effectif * MicroCompetences) * 100',
                'cible_nationale_pct' => (float) $param->get('couverture_cible_nationale_pourcentage', 90.0, $projetId),
            ],
            'IND-108' => [
                'formule' => 'Nb_UAs_alignees_sessions / Nb_UAs_referentiel_filiere * 100',
                'cible_planification_pct' => 80.0,
            ],
            default => ['formule' => 'N/A'],
        };

        return (string) json_encode([
            'code' => $codeIndicateur,
            'captured_at' => now()->toIso8601String(),
            'seuils' => $rules,
        ], JSON_UNESCAPED_UNICODE);
    }
}
