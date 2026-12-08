<?php

namespace Modules\PkgAbsences\Services\Traits\Presence;

use Carbon\Carbon;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgRealisationTache\Services\HistoriqueRealisationTacheService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Trait dédié au calcul dynamique des 4 états de présence (sans table d'états en BDD)
 * et à la préparation des informations de séance.
 */
trait PresenceStateTrait
{
    public const STATUT_EN_ATTENTE = 'EN_ATTENTE';
    public const STATUT_A_VERIFIER = 'A_VERIFIER';
    public const STATUT_PRESENT = 'PRESENT';
    public const STATUT_ABSENT = 'ABSENT';

    /**
     * Retourne la liste des options de statuts calculés (sans persistance en table BDD).
     */
    public function getStatutOptions(): array
    {
        return [
            self::STATUT_EN_ATTENTE => [
                'code' => self::STATUT_EN_ATTENTE,
                'label' => 'En attente',
                'badge' => 'warning',
                'icon' => 'fas fa-hourglass-half',
            ],
            self::STATUT_A_VERIFIER => [
                'code' => self::STATUT_A_VERIFIER,
                'label' => 'À vérifier',
                'badge' => 'info',
                'icon' => 'fas fa-user-check',
            ],
            self::STATUT_PRESENT => [
                'code' => self::STATUT_PRESENT,
                'label' => 'Présent',
                'badge' => 'success',
                'icon' => 'fas fa-check-circle',
            ],
            self::STATUT_ABSENT => [
                'code' => self::STATUT_ABSENT,
                'label' => 'Absent',
                'badge' => 'danger',
                'icon' => 'fas fa-times-circle',
            ],
        ];
    }

    /**
     * Calcule dynamiquement l'un des 4 états d'une présence sans colonne ni table d'états en BDD.
     */
    public function getStatut(Presence $presence): array
    {
        $options = $this->getStatutOptions();

        if ($presence->est_present === true) {
            return $options[self::STATUT_PRESENT];
        }

        if ($presence->est_present === false) {
            return $options[self::STATUT_ABSENT];
        }

        if ($presence->confirme_apprenant_at !== null) {
            return $options[self::STATUT_A_VERIFIER];
        }

        $seanceCloturee = (bool) ($presence->seanceFormation?->est_cloturee ?? false);

        return $seanceCloturee
            ? $options[self::STATUT_ABSENT]
            : $options[self::STATUT_EN_ATTENTE];
    }

    /**
     * Formate une présence en attente pour l'affichage dans la modale de démarrage apprenant.
     */
    public function formatPresencePourModale(Presence $presence): array
    {
        $presence->loadMissing([
            'seanceFormation.seancePlanning.groupe',
            'seanceFormation.seancePlanning.emploiTemps.formateur',
        ]);

        $seanceFormation = $presence->seanceFormation;
        $planning = $seanceFormation?->seancePlanning;
        $codeSeance = $planning?->code_seance ?? 'S1';

        $seances = collect(app(SeanceService::class)->getSeances())->keyBy('id');
        $seanceConfig = $seances->get($codeSeance);

        return [
            'id' => $presence->id,
            'date_seance' => $seanceFormation?->date_seance?->format('d/m/Y') ?? '',
            'code_seance' => $codeSeance,
            'seance_nom' => $seanceConfig['nom'] ?? $codeSeance,
            'groupe_nom' => $planning?->groupe?->nom ?? ($planning?->groupe?->code ?? ''),
            'formateur_nom' => (string) ($planning?->emploiTemps?->formateur ?? ''),
            'statut' => $this->getStatut($presence),
        ];
    }

    /**
     * Indique si l'apprenant a enregistré au moins une activité pédagogique durant la plage horaire de la séance.
     */
    public function hasActivitePedagogiquePendantSeance(Presence $presence): bool
    {
        $presence->loadMissing(['apprenant', 'seanceFormation.seancePlanning']);

        $userId = $presence->apprenant?->user_id;
        $dateSeance = $presence->seanceFormation?->date_seance;
        $codeSeance = $presence->seanceFormation?->seancePlanning?->code_seance;

        if (!$userId || !$dateSeance || !$codeSeance) {
            return false;
        }

        $date = $dateSeance instanceof Carbon ? $dateSeance : Carbon::parse($dateSeance);
        [$start, $end] = app(SeanceService::class)->getSeanceTimeRange($codeSeance, $date);

        return app(HistoriqueRealisationTacheService::class)->hasUserActivityBetween((int) $userId, $start, $end);
    }

    /**
     * Retourne les compteurs des 4 états calculés pour une séance de formation.
     */
    public function getStatutCountsForSeance(int $seanceFormationId): array
    {
        $counts = [
            self::STATUT_EN_ATTENTE => 0,
            self::STATUT_A_VERIFIER => 0,
            self::STATUT_PRESENT => 0,
            self::STATUT_ABSENT => 0,
        ];

        $presences = $this->model->newQuery()
            ->with('seanceFormation')
            ->where('seance_formation_id', $seanceFormationId)
            ->get();

        foreach ($presences as $presence) {
            $code = $this->getStatut($presence)['code'];
            $counts[$code] = ($counts[$code] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * Retourne les absents du jour regroupés par groupe et créneau (S1/S2/S3), sans découpage par sous-groupe.
     */
    public function getAbsentsDuJourParGroupeEtSeance(?int $formateurId = null, ?string $date = null, ?array $groupeIds = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();

        $query = \Modules\PkgAbsences\Models\SeanceFormation::query()
            ->with([
                'seancePlanning.groupe',
                'seancePlanning.emploiTemps.formateur',
                'presences.apprenant',
            ])
            ->whereDate('date_seance', $targetDate);

        if ($formateurId !== null) {
            $query->whereHas('seancePlanning.emploiTemps', function ($q) use ($formateurId) {
                $q->where('formateur_id', $formateurId);
            });
        }

        if ($groupeIds !== null) {
            $query->whereHas('seancePlanning', function ($q) use ($groupeIds) {
                $q->whereIn('groupe_id', !empty($groupeIds) ? $groupeIds : [-1]);
            });
        }

        $seances = $query->orderBy('id')->get();
        $openSeancesCount = $seances->filter(fn ($seance) => !$seance->est_cloturee)->count();
        $closedSeancesCount = $seances->count() - $openSeancesCount;

        $items = [];
        $totalAbsents = 0;

        foreach ($seances as $seance) {
            $planning = $seance->seancePlanning;
            $groupe = $planning?->groupe;
            $absents = [];

            foreach ($seance->presences as $presence) {
                $presence->setRelation('seanceFormation', $seance);
                if ($this->getStatut($presence)['code'] !== self::STATUT_ABSENT) {
                    continue;
                }

                $apprenant = $presence->apprenant;
                $absents[] = [
                    'presence_id' => $presence->id,
                    'apprenant_id' => $presence->apprenant_id,
                    'apprenant_nom' => $apprenant
                        ? trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')) ?: (string) $apprenant
                        : 'Apprenant #' . $presence->apprenant_id,
                ];
            }

            if (empty($absents)) {
                continue;
            }

            $totalAbsents += count($absents);
            $items[] = [
                'seance_formation_id' => $seance->id,
                'groupe_id' => $groupe?->id,
                'groupe_nom' => $groupe?->nom ?? ($groupe?->code ?? 'Groupe non défini'),
                'code_seance' => $planning?->code_seance ?? '-',
                'formateur_nom' => (string) ($planning?->emploiTemps?->formateur ?? '-'),
                'est_cloturee' => (bool) $seance->est_cloturee,
                'absents_count' => count($absents),
                'absents' => $absents,
                'absents_labels' => array_map(fn ($item) => $item['apprenant_nom'], $absents),
            ];
        }

        usort($items, function (array $a, array $b) {
            return [$a['groupe_nom'], $a['code_seance']] <=> [$b['groupe_nom'], $b['code_seance']];
        });

        return [
            'date' => $targetDate,
            'total_seances' => $seances->count(),
            'open_seances_count' => $openSeancesCount,
            'closed_seances_count' => $closedSeancesCount,
            'total_absents' => $totalAbsents,
            'items' => $items,
        ];
    }
}
