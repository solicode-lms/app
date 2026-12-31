<?php

namespace Modules\PkgAbsences\Services\Traits\Presence;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgRealisationTache\Services\SeanceService;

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
        $slotOrder = array_flip(array_values(array_filter(array_column(app(SeanceService::class)->getSeances(), 'id'))));
        $openSeancesCount = $seances->filter(fn ($seance) => !$seance->est_cloturee)->count();
        $closedSeancesCount = $seances->count() - $openSeancesCount;
        $precedentsParSeance = $this->resolvePrecedentAbsentsParSeance($seances, $targetDate, $formateurId, $slotOrder);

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

            $precedent = !$estCloturee
                ? ($precedentsParSeance[$seance->id] ?? ['source' => null, 'codes' => [], 'absent_codes_by_apprenant' => []])
                : ['source' => null, 'codes' => [], 'absent_codes_by_apprenant' => []];

            $nonValidesNouveaux = [];
            $nonValidesDejaAbsents = [];
            $codesDejaAbsents = [];
            foreach ($nonValides as $entry) {
                $appCodes = $precedent['absent_codes_by_apprenant'][$entry['apprenant_id']] ?? null;
                if (!$estCloturee && !empty($appCodes)) {
                    $nonValidesDejaAbsents[] = $entry;
                    foreach ($appCodes as $c) {
                        $codesDejaAbsents[$c] = $c;
                    }
                } else {
                    $nonValidesNouveaux[] = $entry;
                }
            }

            $precedentCodes = !empty($codesDejaAbsents)
                ? array_values(array_intersect($precedent['codes'], $codesDejaAbsents))
                : [];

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
                'non_valides_nouveaux_count' => count($nonValidesNouveaux),
                'non_valides_nouveaux' => $nonValidesNouveaux,
                'non_valides_nouveaux_labels' => array_map(fn ($item) => $item['apprenant_nom'], $nonValidesNouveaux),
                'non_valides_deja_absents_count' => count($nonValidesDejaAbsents),
                'non_valides_deja_absents' => $nonValidesDejaAbsents,
                'non_valides_deja_absents_labels' => array_map(fn ($item) => $item['apprenant_nom'], $nonValidesDejaAbsents),
                'precedent_source' => !empty($nonValidesDejaAbsents) ? $precedent['source'] : null,
                'precedent_codes' => $precedentCodes,
                'absents_count' => count($absents),
                'absents' => $absents,
                'absents_labels' => array_map(fn ($item) => $item['apprenant_nom'], $absents),
            ];
        }

        usort($items, function (array $a, array $b) use ($slotOrder) {
            $orderA = $slotOrder[$a['code_seance']] ?? -1;
            $orderB = $slotOrder[$b['code_seance']] ?? -1;

            return [-$orderA, (int) $a['est_cloturee'], $a['groupe_nom'], -(int) $a['seance_formation_id']]
                <=> [-$orderB, (int) $b['est_cloturee'], $b['groupe_nom'], -(int) $b['seance_formation_id']];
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

    protected function resolvePrecedentAbsentsParSeance(Collection $seancesDuJour, string $targetDate, ?int $formateurId, array $slotOrder): array
    {
        $todayByGroup = $seancesDuJour->filter(fn ($s) => (bool) $s->seancePlanning?->groupe_id)
            ->groupBy(fn ($s) => $s->seancePlanning->groupe_id);

        $result = [];
        $needYesterday = [];

        foreach ($seancesDuJour as $seance) {
            $gid = $seance->seancePlanning?->groupe_id;
            if ($seance->est_cloturee || !$gid) {
                continue;
            }

            $currentOrder = $slotOrder[$seance->seancePlanning?->code_seance ?? ''] ?? PHP_INT_MAX;
            $bestEarlier = ($todayByGroup->get($gid) ?? collect())
                ->filter(function (SeanceFormation $other) use ($seance, $slotOrder, $currentOrder) {
                    if ($other->id === $seance->id) {
                        return false;
                    }
                    $order = $slotOrder[$other->seancePlanning?->code_seance ?? ''] ?? PHP_INT_MAX;
                    return $order < $currentOrder || ($other->est_cloturee && $order <= $currentOrder);
                })
                ->sortByDesc(fn (SeanceFormation $s) => [($slotOrder[$s->seancePlanning?->code_seance ?? ''] ?? PHP_INT_MAX), $s->id])
                ->first();

            if ($bestEarlier !== null) {
                $code = $bestEarlier->seancePlanning?->code_seance ?? '-';
                $absentByApp = array_fill_keys($this->extractAbsentApprenantIds($bestEarlier), [$code]);
                $result[$seance->id] = ['source' => 'seance_passee', 'codes' => [$code], 'absent_codes_by_apprenant' => $absentByApp];
            } else {
                $needYesterday[$seance->id] = $gid;
            }
        }

        if (empty($needYesterday)) {
            return $result;
        }

        $yQuery = SeanceFormation::query()
            ->with(['seancePlanning', 'presences'])
            ->whereDate('date_seance', Carbon::parse($targetDate)->subDay()->toDateString())
            ->whereHas('seancePlanning', fn ($q) => $q->whereIn('groupe_id', array_values(array_unique($needYesterday))));

        if ($formateurId !== null) {
            $yQuery->whereHas('seancePlanning.emploiTemps', fn ($q) => $q->where('formateur_id', $formateurId));
        }

        $yesterdayByGroup = $yQuery->orderBy('id')->get()
            ->filter(fn ($s) => (bool) $s->seancePlanning?->groupe_id)
            ->groupBy(fn ($s) => $s->seancePlanning->groupe_id);

        foreach ($needYesterday as $seanceId => $gid) {
            $ySeances = ($yesterdayByGroup->get($gid) ?? collect())
                ->sortBy(fn (SeanceFormation $s) => [($slotOrder[$s->seancePlanning?->code_seance ?? ''] ?? PHP_INT_MAX), $s->id]);

            $codes = [];
            $absentByApp = [];
            foreach ($ySeances as $ySeance) {
                $code = $ySeance->seancePlanning?->code_seance ?? '-';
                foreach ($this->extractAbsentApprenantIds($ySeance) as $appId) {
                    $codes[$code] = $code;
                    $absentByApp[$appId][$code] = $code;
                }
            }

            $result[$seanceId] = [
                'source' => !empty($absentByApp) ? 'hier' : null,
                'codes' => array_values($codes),
                'absent_codes_by_apprenant' => array_map('array_values', $absentByApp),
            ];
        }

        return $result;
    }

    protected function extractAbsentApprenantIds(SeanceFormation $seance): array
    {
        $ids = [];
        foreach ($seance->presences as $presence) {
            $presence->setRelation('seanceFormation', $seance);
            if ($this->getStatut($presence)['code'] === self::STATUT_ABSENT) {
                $ids[$presence->apprenant_id] = $presence->apprenant_id;
            }
        }

        return array_values($ids);
    }

    protected function formatPresenceApprenantNom(Presence $presence): string
    {
        $apprenant = $presence->apprenant;

        return $apprenant
            ? (trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')) ?: (string) $apprenant)
            : 'Apprenant #' . $presence->apprenant_id;
    }

    /**
     * Retourne le statut officiel de présence du jour d'un apprenant via `$this->getStatut()`.
     *
     * @return array{presence_code: string, presence_label: string}
     */
    public function getPresenceDuJourApprenant(int $apprenantId, string $date): array
    {
        $presence = Presence::query()
            ->with('seanceFormation')
            ->where('apprenant_id', $apprenantId)
            ->whereHas('seanceFormation', fn ($q) => $q->whereDate('date_seance', $date))
            ->orderByDesc('id')
            ->first();

        if (!$presence) {
            return [
                'presence_code' => 'NON_CONVOQUE',
                'presence_label' => __('Aucune séance'),
            ];
        }

        $statut = $this->getStatut($presence);

        return [
            'presence_code' => (string) ($statut['code'] ?? 'EN_ATTENTE'),
            'presence_label' => (string) ($statut['label'] ?? __('En attente')),
        ];
    }

    /**
     * Synthèse officielle d'assiduité du jour via `$this->getStatut()` (source unique de vérité métier).
     *
     * @param  array<int, int>  $groupeIds
     * @return array{absents_confirmes: int, presents_confirmes: int, total_convoques: int, a_verifier_count: int, en_attente_count: int, non_valides_total: int, taux_assiduite_pct: ?float}
     */
    public function getSyntheseAssiduiteJour(string $date, array $groupeIds = []): array
    {
        $query = Presence::query()
            ->with('seanceFormation')
            ->whereHas('seanceFormation', function ($q) use ($date, $groupeIds) {
                $q->whereDate('date_seance', $date);
                if (!empty($groupeIds)) {
                    $q->whereHas('seancePlanning', fn ($pq) => $pq->whereIn('groupe_id', $groupeIds));
                }
            });

        $totalConvoques = 0;
        $presentsConfirmes = 0;
        $absentsConfirmes = 0;
        $aVerifier = 0;
        $enAttente = 0;

        foreach ($query->get() as $presence) {
            $totalConvoques++;
            $code = (string) ($this->getStatut($presence)['code'] ?? '');
            match ($code) {
                self::STATUT_PRESENT => $presentsConfirmes++,
                self::STATUT_ABSENT => $absentsConfirmes++,
                self::STATUT_A_VERIFIER => $aVerifier++,
                default => $enAttente++,
            };
        }

        return [
            'absents_confirmes' => $absentsConfirmes,
            'presents_confirmes' => $presentsConfirmes,
            'total_convoques' => $totalConvoques,
            'a_verifier_count' => $aVerifier,
            'en_attente_count' => $enAttente,
            'non_valides_total' => $aVerifier + $enAttente,
            'taux_assiduite_pct' => $totalConvoques > 0
                ? round(($presentsConfirmes / $totalConvoques) * 100, 1)
                : null,
        ];
    }
}
