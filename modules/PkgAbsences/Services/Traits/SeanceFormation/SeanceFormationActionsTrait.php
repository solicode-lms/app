<?php

namespace Modules\PkgAbsences\Services\Traits\SeanceFormation;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Trait dédié aux actions métier sur les séances de formation (statut temporel, confirmation, clôture, réouverture).
 */
trait SeanceFormationActionsTrait
{
    /**
     * Indique si le créneau de la séance de formation est actuellement en cours.
     */
    public function estSeanceEnCours(SeanceFormation $seanceFormation, ?Carbon $now = null): bool
    {
        $now = $now ? $now->copy() : Carbon::now();
        $seanceFormation->loadMissing('seancePlanning');
        $codeSeance = $seanceFormation->seancePlanning?->code_seance;
        if (!$codeSeance || !$seanceFormation->date_seance) {
            return false;
        }

        [$start, $end] = app(SeanceService::class)
            ->getSeanceTimeRange($codeSeance, Carbon::parse($seanceFormation->date_seance));

        return $now->between($start, $end);
    }

    /**
     * Indique si le créneau de la séance de formation est déjà terminé.
     */
    public function estSeancePassee(SeanceFormation $seanceFormation, ?Carbon $now = null): bool
    {
        $now = $now ? $now->copy() : Carbon::now();
        $seanceFormation->loadMissing('seancePlanning');
        $codeSeance = $seanceFormation->seancePlanning?->code_seance;
        if (!$codeSeance || !$seanceFormation->date_seance) {
            return false;
        }

        [, $end] = app(SeanceService::class)
            ->getSeanceTimeRange($codeSeance, Carbon::parse($seanceFormation->date_seance));

        return $now->gt($end);
    }

    /**
     * Active ou désactive le forçage de demande de confirmation côté apprenants.
     *
     * @throws BlException
     */
    public function forcerConfirmationApprenant(int $seanceFormationId, bool $forcer = true): SeanceFormation
    {
        $seanceFormation = $this->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        if ($seanceFormation->est_cloturee) {
            throw new BlException(__("Impossible de forcer la confirmation : cette séance est déjà clôturée."));
        }

        if (!Schema::hasColumn('seance_formations', 'forcer_confirmation_apprenant')) {
            throw new BlException(__("La colonne forcer_confirmation_apprenant est absente : veuillez exécuter php artisan migrate."));
        }

        $seanceFormation->forceFill(['forcer_confirmation_apprenant' => $forcer])->save();

        return $seanceFormation->refresh();
    }

    /**
     * Clôture la séance de formation : valide les apprenants ayant confirmé comme présents,
     * puis marque les apprenants non confirmés comme absents.
     *
     * @throws BlException
     */
    public function cloturerSeance(int $seanceFormationId): SeanceFormation
    {
        $seanceFormation = $this->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        $presenceService = app(PresenceService::class);
        $presenceService->validerToutesConfirmationsSeance($seanceFormation->id);

        if (!$seanceFormation->est_cloturee) {
            $this->update($seanceFormation, ['est_cloturee' => true]);
            $seanceFormation->refresh();
        }

        $presenceService->marquerNonConfirmesAbsents($seanceFormation->id);

        return $seanceFormation;
    }

    /**
     * Réouvre une séance clôturée pour permettre la reprise de l'appel.
     *
     * @throws BlException
     */
    public function reouvrirSeance(int $seanceFormationId): SeanceFormation
    {
        $seanceFormation = $this->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        if ($seanceFormation->est_cloturee) {
            $this->update($seanceFormation, ['est_cloturee' => false]);
            $seanceFormation->refresh();
        }

        return $seanceFormation;
    }

    /**
     * Retourne les séances non encore clôturées (jusqu'à aujourd'hui) avec compteurs et indicateur de retard > 24h.
     */
    public function getSeancesNonFermees(?int $formateurId = null, ?Carbon $now = null, ?array $groupeIds = null): array
    {
        $now = $now ? $now->copy() : Carbon::now();

        $query = $this->model->newQuery()
            ->with([
                'seancePlanning.groupe',
                'seancePlanning.emploiTemps.formateur',
                'presences',
            ])
            ->where('est_cloturee', false)
            ->whereDate('date_seance', '<=', $now->toDateString())
            ->orderBy('date_seance')
            ->orderBy('id');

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

        $presenceService = app(PresenceService::class);
        $seanceService = app(SeanceService::class);

        $items = [];
        $over24hCount = 0;
        $totalAVerifier = 0;

        foreach ($query->get() as $seance) {
            $planning = $seance->seancePlanning;
            $codeSeance = $planning?->code_seance ?? '-';
            $groupe = $planning?->groupe;
            $dateSeance = $seance->date_seance ? Carbon::parse($seance->date_seance) : $now->copy();

            if ($codeSeance !== '-' && $seance->date_seance) {
                [, $end] = $seanceService->getSeanceTimeRange($codeSeance, $dateSeance);
            } else {
                $end = $dateSeance->copy()->endOfDay();
            }

            $isPassee = $now->gt($end);
            $hoursElapsed = $isPassee ? (int) floor($end->diffInMinutes($now) / 60) : 0;
            $isOver24h = $isPassee && $hoursElapsed >= 24;
            if ($isOver24h) {
                $over24hCount++;
            }

            $aVerifierCount = 0;
            $enAttenteCount = 0;
            foreach ($seance->presences as $presence) {
                $presence->setRelation('seanceFormation', $seance);
                $code = $presenceService->getStatut($presence)['code'];
                if ($code === PresenceService::STATUT_A_VERIFIER) {
                    $aVerifierCount++;
                } elseif ($code === PresenceService::STATUT_EN_ATTENTE) {
                    $enAttenteCount++;
                }
            }

            $totalAVerifier += $aVerifierCount;

            $items[] = [
                'id' => $seance->id,
                'date_seance' => $dateSeance->format('d/m/Y'),
                'date_seance_iso' => $dateSeance->toDateString(),
                'code_seance' => $codeSeance,
                'groupe_id' => $groupe?->id,
                'groupe_nom' => $groupe?->nom ?? ($groupe?->code ?? 'Groupe non défini'),
                'formateur_nom' => (string) ($planning?->emploiTemps?->formateur ?? '-'),
                'a_verifier_count' => $aVerifierCount,
                'en_attente_count' => $enAttenteCount,
                'presences_count' => $seance->presences->count(),
                'is_passee' => $isPassee,
                'is_over_24h' => $isOver24h,
                'hours_elapsed' => $hoursElapsed,
            ];
        }

        return [
            'total_non_fermees' => count($items),
            'over_24h_count' => $over24hCount,
            'total_a_verifier' => $totalAVerifier,
            'items' => $items,
        ];
    }
}
