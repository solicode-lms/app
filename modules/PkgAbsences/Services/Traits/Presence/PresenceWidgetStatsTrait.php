<?php

namespace Modules\PkgAbsences\Services\Traits\Presence;

use Carbon\Carbon;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;

/**
 * Trait dédié aux statistiques journalières de présence/absence pour les widgets (ex: AbsentsJourWidget).
 */
trait PresenceWidgetStatsTrait
{
    /**
     * Retourne le suivi journalier des séances du jour regroupé par groupe et créneau :
     * - Séances ouvertes : toutes incluses avec comptage validés (PRESENT + A_VERIFIER), non validés (EN_ATTENTE) et absents.
     * - Séances clôturées : incluses uniquement lorsqu'au moins un apprenant est absent.
     */
    public function getAbsentsDuJourParGroupeEtSeance(?int $formateurId = null, ?string $date = null, ?array $groupeIds = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();

        $query = SeanceFormation::query()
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
        $totalValides = 0;
        $totalNonValides = 0;
        $openValidesCount = 0;
        $openNonValidesCount = 0;
        $openTotalApprenants = 0;

        foreach ($seances as $seance) {
            $planning = $seance->seancePlanning;
            $groupe = $planning?->groupe;
            $estCloturee = (bool) $seance->est_cloturee;

            $presentsCount = 0;
            $aVerifierCount = 0;
            $validesCount = 0;
            $nonValides = [];
            $absents = [];

            $sortedPresences = $seance->presences->sortBy(
                fn (Presence $p) => mb_strtolower($this->formatPresenceApprenantNom($p))
            );

            foreach ($sortedPresences as $presence) {
                $presence->setRelation('seanceFormation', $seance);
                $statutCode = $this->getStatut($presence)['code'];

                if ($statutCode === self::STATUT_PRESENT) {
                    $presentsCount++;
                    $validesCount++;
                    continue;
                }

                if ($statutCode === self::STATUT_A_VERIFIER) {
                    $aVerifierCount++;
                    $validesCount++;
                    continue;
                }

                $entry = [
                    'presence_id' => $presence->id,
                    'apprenant_id' => $presence->apprenant_id,
                    'apprenant_nom' => $this->formatPresenceApprenantNom($presence),
                ];

                if ($statutCode === self::STATUT_EN_ATTENTE) {
                    $nonValides[] = $entry;
                } elseif ($statutCode === self::STATUT_ABSENT) {
                    $absents[] = $entry;
                }
            }

            $totalApprenants = $sortedPresences->count();
            $totalAbsents += count($absents);
            $totalValides += $validesCount;
            $totalNonValides += count($nonValides);

            if (!$estCloturee) {
                $openValidesCount += $validesCount;
                $openNonValidesCount += count($nonValides);
                $openTotalApprenants += $totalApprenants;
            }

            if ($estCloturee && empty($absents)) {
                continue;
            }

            $items[] = [
                'seance_formation_id' => $seance->id,
                'groupe_id' => $groupe?->id,
                'groupe_nom' => $groupe?->nom ?? ($groupe?->code ?? 'Groupe non défini'),
                'code_seance' => $planning?->code_seance ?? '-',
                'formateur_nom' => (string) ($planning?->emploiTemps?->formateur ?? '-'),
                'est_cloturee' => $estCloturee,
                'total_apprenants' => $totalApprenants,
                'presents_count' => $presentsCount,
                'a_verifier_count' => $aVerifierCount,
                'valides_count' => $validesCount,
                'non_valides_count' => count($nonValides),
                'non_valides' => $nonValides,
                'non_valides_labels' => array_map(fn ($item) => $item['apprenant_nom'], $nonValides),
                'absents_count' => count($absents),
                'absents' => $absents,
                'absents_labels' => array_map(fn ($item) => $item['apprenant_nom'], $absents),
            ];
        }

        usort($items, function (array $a, array $b) {
            return [(int) $a['est_cloturee'], $a['groupe_nom'], $a['code_seance']]
                <=> [(int) $b['est_cloturee'], $b['groupe_nom'], $b['code_seance']];
        });

        return [
            'date' => $targetDate,
            'total_seances' => $seances->count(),
            'open_seances_count' => $openSeancesCount,
            'closed_seances_count' => $closedSeancesCount,
            'total_absents' => $totalAbsents,
            'total_valides' => $totalValides,
            'total_non_valides' => $totalNonValides,
            'open_valides_count' => $openValidesCount,
            'open_non_valides_count' => $openNonValidesCount,
            'open_total_apprenants' => $openTotalApprenants,
            'items' => $items,
        ];
    }

    protected function formatPresenceApprenantNom(Presence $presence): string
    {
        $apprenant = $presence->apprenant;

        return $apprenant
            ? (trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')) ?: (string) $apprenant)
            : 'Apprenant #' . $presence->apprenant_id;
    }
}
