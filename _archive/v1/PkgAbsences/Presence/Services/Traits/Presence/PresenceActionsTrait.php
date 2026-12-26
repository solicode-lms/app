<?php

namespace Modules\PkgAbsences\Services\Traits\Presence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Trait dédié aux actions métier sur les présences (initialisation, confirmation apprenant, validation formateur, clôture).
 */
trait PresenceActionsTrait
{
    /**
     * Initialise de manière idempotente une ligne de présence (EN_ATTENTE) pour chaque apprenant actif du groupe.
     */
    public function initialiserPresencesPourSeance(SeanceFormation $seanceFormation): int
    {
        $planning = app(SeancePlanningService::class)->find((int) $seanceFormation->seance_planning_id);
        if (!$planning) {
            return 0;
        }

        $groupe = app(GroupeService::class)->find((int) $planning->groupe_id);
        if (!$groupe) {
            return 0;
        }

        $apprenants = $groupe->apprenants()->where('actif', true)->get();
        if ($apprenants->isEmpty()) {
            return 0;
        }

        $existants = $this->model->newQuery()
            ->where('seance_formation_id', $seanceFormation->id)
            ->pluck('apprenant_id')
            ->all();

        $crees = 0;
        foreach ($apprenants as $apprenant) {
            if (in_array($apprenant->id, $existants, true)) {
                continue;
            }

            $this->create([
                'seance_formation_id' => $seanceFormation->id,
                'apprenant_id' => $apprenant->id,
                'confirme_apprenant_at' => null,
                'est_present' => null,
            ]);
            $crees++;
        }

        return $crees;
    }

    /**
     * Recherche la présence ouverte que l'apprenant doit confirmer :
     * - séance actuellement en cours (date_seance = aujourd'hui et code_seance = créneau actif),
     * - ou séance passée/hors créneau explicitement forcée par le formateur.
     */
    public function getPresenceAConfirmerPourApprenant(int $apprenantId, ?Carbon $now = null): ?Presence
    {
        $now = $now ? $now->copy() : Carbon::now();
        $today = $now->toDateString();
        $seanceCourante = app(SeanceService::class)->getCurrentSeance($now);
        $hasForcerColumn = Schema::hasColumn('seance_formations', 'forcer_confirmation_apprenant');

        $presences = $this->model->newQuery()
            ->with([
                'apprenant',
                'seanceFormation.seancePlanning.groupe',
                'seanceFormation.seancePlanning.emploiTemps.formateur',
            ])
            ->where('apprenant_id', $apprenantId)
            ->whereNull('confirme_apprenant_at')
            ->whereNull('est_present')
            ->whereHas('seanceFormation', function ($query) use ($today, $hasForcerColumn) {
                $query->where('est_cloturee', false);
                if ($hasForcerColumn) {
                    $query->where(function ($sub) use ($today) {
                        $sub->whereDate('date_seance', $today)
                            ->orWhere('forcer_confirmation_apprenant', true);
                    });
                } else {
                    $query->whereDate('date_seance', $today);
                }
            })
            ->orderByDesc('id')
            ->get();

        if ($presences->isEmpty()) {
            return null;
        }

        if ($seanceCourante !== null) {
            $prioritaire = $presences->first(function (Presence $p) use ($today, $seanceCourante) {
                return $p->seanceFormation?->date_seance?->toDateString() === $today
                    && $p->seanceFormation?->seancePlanning?->code_seance === $seanceCourante['id'];
            });
            if ($prioritaire) {
                return $prioritaire;
            }
        }

        if ($hasForcerColumn) {
            $forcee = $presences->first(
                fn (Presence $p) => (bool) ($p->seanceFormation?->forcer_confirmation_apprenant ?? false)
            );
            if ($forcee) {
                return $forcee;
            }
        }

        return null;
    }

    /**
     * Enregistre la confirmation de présence par l'apprenant (passage de EN_ATTENTE à A_VERIFIER).
     *
     * @throws BlException
     */
    public function confirmerPresenceApprenant(int $presenceId, int $apprenantId): Presence
    {
        $presence = $this->model->newQuery()
            ->with('seanceFormation')
            ->find($presenceId);

        if (!$presence || (int) $presence->apprenant_id !== $apprenantId) {
            throw new BlException(__("Présence introuvable ou non autorisée pour cet apprenant."));
        }

        if ($presence->seanceFormation?->est_cloturee) {
            throw new BlException(__("La séance est clôturée : la confirmation de présence n'est plus possible."));
        }

        if ($presence->est_present !== null) {
            throw new BlException(__("Votre présence a déjà été statuée par le formateur."));
        }

        if ($presence->confirme_apprenant_at === null) {
            $this->update($presence, ['confirme_apprenant_at' => Carbon::now()]);
            $presence->refresh();
        }

        return $presence;
    }

    /**
     * Permet au formateur de valider (Présent) ou invalider (Absent) une présence.
     *
     * @throws BlException
     */
    public function validerPresence(int $presenceId, bool $estPresent, ?int $formateurId = null): Presence
    {
        $presence = $this->model->newQuery()
            ->with('seanceFormation.seancePlanning.emploiTemps')
            ->find($presenceId);

        if (!$presence) {
            throw new BlException(__("Présence introuvable."));
        }

        if ($formateurId !== null) {
            $ownerFormateurId = (int) ($presence->seanceFormation?->seancePlanning?->emploiTemps?->formateur_id ?? 0);
            if ($ownerFormateurId !== $formateurId) {
                throw new BlException(__("Vous n'êtes pas autorisé à modifier les présences de cette séance."));
            }
        }

        $this->update($presence, ['est_present' => $estPresent]);

        return $presence->refresh();
    }

    /**
     * Valide en lot toutes les présences en statut A_VERIFIER d'une séance vers PRESENT.
     *
     * @throws BlException
     */
    public function validerToutesConfirmationsSeance(int $seanceFormationId, ?int $formateurId = null): int
    {
        $seanceFormation = app(SeanceFormationService::class)->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        if ($formateurId !== null) {
            $seanceFormation->loadMissing('seancePlanning.emploiTemps');
            $ownerFormateurId = (int) ($seanceFormation->seancePlanning?->emploiTemps?->formateur_id ?? 0);
            if ($ownerFormateurId !== $formateurId) {
                throw new BlException(__("Vous n'êtes pas autorisé à valider cette séance."));
            }
        }

        $aVerifier = $this->model->newQuery()
            ->where('seance_formation_id', $seanceFormationId)
            ->whereNotNull('confirme_apprenant_at')
            ->whereNull('est_present')
            ->get();

        $count = 0;
        foreach ($aVerifier as $presence) {
            $this->update($presence, ['est_present' => true]);
            $count++;
        }

        return $count;
    }

    /**
     * Marque automatiquement absents (est_present = false) les apprenants qui n'ont pas confirmé leur présence à la clôture.
     */
    public function marquerNonConfirmesAbsents(int $seanceFormationId): int
    {
        $presences = $this->model->newQuery()
            ->where('seance_formation_id', $seanceFormationId)
            ->whereNull('confirme_apprenant_at')
            ->whereNull('est_present')
            ->get();

        $count = 0;
        foreach ($presences as $presence) {
            $this->update($presence, ['est_present' => false]);
            $count++;
        }

        return $count;
    }

    /**
     * Marque en lot toutes les présences « En attente » (sans décision et non confirmées) d'une séance ouverte.
     *
     * @throws BlException
     */
    public function marquerEnAttentePourSeance(int $seanceFormationId, bool $estPresent, ?int $formateurId = null): int
    {
        $seanceFormation = app(SeanceFormationService::class)->find($seanceFormationId);
        if (!$seanceFormation) {
            throw new BlException(__("Séance de formation introuvable."));
        }

        if ($formateurId !== null) {
            $seanceFormation->loadMissing('seancePlanning.emploiTemps');
            $ownerFormateurId = (int) ($seanceFormation->seancePlanning?->emploiTemps?->formateur_id ?? 0);
            if ($ownerFormateurId !== $formateurId) {
                throw new BlException(__("Vous n'êtes pas autorisé à modifier cette séance."));
            }
        }

        if ($seanceFormation->est_cloturee) {
            throw new BlException(__("Impossible de modifier les présences : cette séance est clôturée."));
        }

        $presences = $this->model->newQuery()
            ->where('seance_formation_id', $seanceFormationId)
            ->whereNull('confirme_apprenant_at')
            ->whereNull('est_present')
            ->get();

        $count = 0;
        foreach ($presences as $presence) {
            $this->update($presence, ['est_present' => $estPresent]);
            $count++;
        }

        return $count;
    }

    public function marquerTousEnAttentePresents(int $seanceFormationId, ?int $formateurId = null): int
    {
        return $this->marquerEnAttentePourSeance($seanceFormationId, true, $formateurId);
    }

    public function marquerTousEnAttenteAbsents(int $seanceFormationId, ?int $formateurId = null): int
    {
        return $this->marquerEnAttentePourSeance($seanceFormationId, false, $formateurId);
    }
}
