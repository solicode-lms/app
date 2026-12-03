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
}
