<?php

namespace Modules\PkgAbsences\Services\Traits\SeanceFormation;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Trait dédié à l'automatisation de création et de clôture des séances de formation.
 */
trait SeanceFormationAutoTrait
{
    /**
     * Retourne l'ordre chronologique journalier d'un créneau (S1=0, S2=1, S3=2...).
     */
    protected function resolveCreneauOrder(?string $codeSeance): int
    {
        if (!$codeSeance) {
            return 999;
        }

        $seances = app(SeanceService::class)->getSeances();
        foreach (array_values($seances) as $index => $seance) {
            if (($seance['id'] ?? null) === $codeSeance) {
                return (int) $index;
            }
        }

        return 999;
    }

    /**
     * Indique si l'emploi du temps rattaché à la séance active la gestion automatique d'absence.
     */
    public function estGestionAutomatiqueActivePourSeance(SeanceFormation $seance): bool
    {
        $seance->loadMissing('seancePlanning.emploiTemps');
        $emploiTemp = $seance->seancePlanning?->emploiTemps;

        if (!$emploiTemp || !$emploiTemp->est_actif) {
            return false;
        }

        return app(EmploiTempService::class)->estGestionAutomatiqueActive($emploiTemp);
    }

    /**
     * Détermine si une séance ouverte est éligible à la clôture automatique :
     * - toute séance créée automatiquement (est_creee_automatiquement = true),
     * - ou toute séance créée manuellement pendant ou avant son créneau (created_at <= fin_creneau).
     * Exclut strictement les anciennes séances créées rétroactivement après expiration de leur créneau.
     */
    public function estEligibleClotureAutomatique(SeanceFormation $seance): bool
    {
        if ((bool) ($seance->est_creee_automatiquement ?? false)) {
            return true;
        }

        $seance->loadMissing('seancePlanning');
        $codeSeance = $seance->seancePlanning?->code_seance;
        if (!$codeSeance || !$seance->date_seance || !$seance->created_at) {
            return false;
        }

        [, $slotEnd] = app(SeanceService::class)
            ->getSeanceTimeRange($codeSeance, Carbon::parse($seance->date_seance));

        return Carbon::parse($seance->created_at)->lte($slotEnd);
    }

    /**
     * Clôture automatiquement toutes les séances ouvertes éligibles ayant dépassé leur créneau horaire
     * pour les emplois du temps actifs en gestion automatique d'absence.
     */
    public function cloturerSeancesAutomatiquesDepassees(?Carbon $now = null, ?int $formateurId = null): int
    {
        $now = $now ? $now->copy() : Carbon::now();

        $ouvertes = $this->model->newQuery()
            ->with('seancePlanning.emploiTemps')
            ->where('est_cloturee', false)
            ->whereHas('seancePlanning.emploiTemps', function (Builder $q) use ($formateurId) {
                $q->where('est_actif', true);
                if ($formateurId !== null) {
                    $q->where('formateur_id', $formateurId);
                }
            })
            ->orderBy('date_seance')
            ->orderBy('id')
            ->get();

        $closedCount = 0;
        foreach ($ouvertes as $seance) {
            if (
                $this->estGestionAutomatiqueActivePourSeance($seance)
                && $this->estSeancePassee($seance, $now)
                && $this->estEligibleClotureAutomatique($seance)
            ) {
                $this->cloturerSeance($seance->id);
                $closedCount++;
            }
        }

        return $closedCount;
    }

    /**
     * Clôture automatiquement les séances ouvertes éligibles strictement antérieures à une séance nouvellement créée.
     */
    public function cloturerSeancesAutomatiquesPrecedentes(SeanceFormation $nouvelleSeance): int
    {
        $nouvelleSeance->loadMissing('seancePlanning.emploiTemps');
        if (!$this->estGestionAutomatiqueActivePourSeance($nouvelleSeance)) {
            return 0;
        }

        $formateurId = (int) ($nouvelleSeance->seancePlanning?->emploiTemps?->formateur_id ?? 0);
        if ($formateurId <= 0 || !$nouvelleSeance->date_seance) {
            return 0;
        }

        $newDateStr = Carbon::parse($nouvelleSeance->date_seance)->toDateString();
        $newOrder = $this->resolveCreneauOrder($nouvelleSeance->seancePlanning?->code_seance);

        $candidates = $this->model->newQuery()
            ->with('seancePlanning.emploiTemps')
            ->where('id', '!=', $nouvelleSeance->id)
            ->where('est_cloturee', false)
            ->whereDate('date_seance', '<=', $newDateStr)
            ->whereHas('seancePlanning.emploiTemps', function (Builder $q) use ($formateurId) {
                $q->where('est_actif', true)
                    ->where('formateur_id', $formateurId);
            })
            ->orderBy('date_seance')
            ->orderBy('id')
            ->get();

        $closedCount = 0;
        foreach ($candidates as $candidate) {
            $candidateDateStr = $candidate->date_seance?->toDateString();
            if (!$candidateDateStr) {
                continue;
            }

            $isStrictlyEarlier = $candidateDateStr < $newDateStr
                || (
                    $candidateDateStr === $newDateStr
                    && $this->resolveCreneauOrder($candidate->seancePlanning?->code_seance) < $newOrder
                );

            if (
                $isStrictlyEarlier
                && $this->estGestionAutomatiqueActivePourSeance($candidate)
                && $this->estEligibleClotureAutomatique($candidate)
            ) {
                $this->cloturerSeance($candidate->id);
                $closedCount++;
            }
        }

        return $closedCount;
    }

    /**
     * Crée automatiquement les séances de formation manquantes pour le créneau horaire courant
     * lorsque l'emploi du temps actif a la gestion automatique d'absence activée.
     */
    public function creerSeancesAutomatiquesPourCreneauCourant(
        ?Carbon $now = null,
        ?int $apprenantId = null,
        ?int $formateurId = null
    ): Collection {
        $now = $now ? $now->copy() : Carbon::now();
        $seanceCourante = app(SeanceService::class)->getCurrentSeance($now);
        if ($seanceCourante === null) {
            return new Collection();
        }

        $codeSeance = $seanceCourante['id'];
        $dateStr = $now->toDateString();
        $jourSemaine = $now->dayOfWeekIso;
        $emploiTempService = app(EmploiTempService::class);

        $plannings = SeancePlanning::query()
            ->with(['emploiTemps', 'groupe'])
            ->where('jour_semaine', $jourSemaine)
            ->where('code_seance', $codeSeance)
            ->where('est_confirmee', true)
            ->whereHas('emploiTemps', function (Builder $q) use ($dateStr, $formateurId) {
                $q->where('est_actif', true)
                    ->whereDate('date_debut', '<=', $dateStr)
                    ->whereDate('date_fin', '>=', $dateStr);

                if ($formateurId !== null) {
                    $q->where('formateur_id', $formateurId);
                }
            })
            ->when($apprenantId !== null, function (Builder $q) use ($apprenantId) {
                $q->whereHas('groupe.apprenants', function (Builder $aq) use ($apprenantId) {
                    $aq->where('apprenants.id', $apprenantId)
                        ->where('apprenants.actif', true);
                });
            })
            ->whereDoesntHave('seanceFormations', fn (Builder $sf) => $sf->whereDate('date_seance', $dateStr))
            ->orderBy('id')
            ->get();

        $created = new Collection();
        foreach ($plannings as $planning) {
            if (!$planning->emploiTemps || !$emploiTempService->estGestionAutomatiqueActive($planning->emploiTemps)) {
                continue;
            }

            try {
                $seance = $this->create([
                    'seance_planning_id' => $planning->id,
                    'date_seance' => $dateStr,
                    'est_cloturee' => false,
                    'est_creee_automatiquement' => true,
                ]);
                $created->push($seance);
            } catch (BlException|QueryException) {
                // Concurrence éventuelle déjà gérée par la contrainte d'unicité uq_seance_planning_date.
            }
        }

        return $created;
    }

    /**
     * Synchronise les séances automatiques : clôture les séances éligibles dépassées,
     * puis ouvre automatiquement les séances du créneau courant.
     */
    public function synchroniserSeancesAutomatiques(
        ?Carbon $now = null,
        ?int $apprenantId = null,
        ?int $formateurId = null
    ): array {
        $closedCount = $this->cloturerSeancesAutomatiquesDepassees($now, $formateurId);
        $created = $this->creerSeancesAutomatiquesPourCreneauCourant($now, $apprenantId, $formateurId);

        return [
            'closed_count' => $closedCount,
            'created_count' => $created->count(),
            'created' => $created,
        ];
    }
}
