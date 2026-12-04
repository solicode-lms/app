<?php

namespace Modules\PkgAbsences\Services\Traits\EmploiTemp;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgFormation\Services\AnneeFormationService;

/**
 * Trait dédié aux actions métier sur les emplois du temps (clôture, auto-création et clonage).
 */
trait EmploiTempActionsTrait
{
    /**
     * Calcule le 31/07 de la fin d'année de formation correspondant à une date de référence.
     */
    public function getDateFinAnneeFormation(?Carbon $dateReference = null): Carbon
    {
        $date = ($dateReference ? $dateReference->copy() : Carbon::now())->startOfDay();
        $anneeFin = $date->month >= 8 ? $date->year + 1 : $date->year;

        return Carbon::create($anneeFin, 7, 31)->startOfDay();
    }

    /**
     * Empêche la suppression d'un emploi du temps s'il possède des séances de formation.
     *
     * @throws BlException
     */
    public function beforeDeleteRules($emploiTemp): void
    {
        if (!$emploiTemp) {
            return;
        }
        $count = SeanceFormation::query()
            ->whereHas('seancePlanning', fn (Builder $q) => $q->where('emploi_temps_id', $emploiTemp->id))
            ->count();
        if ($count > 0) {
            throw new BlException(__(
                "Impossible de supprimer cet emploi du temps : {$count} séance(s) de formation y sont encore rattachée(s). Supprimez d'abord toutes les séances de formation associées."
            ));
        }
    }

    /**
     * Fixe la date de fin de l'ancien emploi du temps actif à la veille du nouveau (bornée à date_debut)
     * et le passe en état inactif.
     */
    protected function cloturerAutresEmploisActifs(EmploiTemp $emploiTempActif): void
    {
        $actifsPrecedents = $this->model->newQuery()
            ->where('formateur_id', $emploiTempActif->formateur_id)
            ->where('id', '!=', $emploiTempActif->id)
            ->where('est_actif', true)
            ->orderByDesc('date_debut')
            ->orderByDesc('id')
            ->get();

        if ($actifsPrecedents->isEmpty()) {
            return;
        }

        $veille = Carbon::parse($emploiTempActif->date_debut)->subDay()->startOfDay();

        foreach ($actifsPrecedents as $ancien) {
            $dateFin = $ancien->date_debut && $veille->lt(Carbon::parse($ancien->date_debut)->startOfDay())
                ? Carbon::parse($ancien->date_debut)->toDateString()
                : $veille->toDateString();

            $this->update($ancien, ['date_fin' => $dateFin, 'est_actif' => false]);
        }
    }

    /**
     * Retourne l'emploi du temps actif couvrant une date pour un formateur,
     * ou en crée automatiquement un jusqu'au 31/07 de l'année de formation en cours.
     */
    public function ensureEmploiTempPourFormateurEtDate(int $formateurId, ?Carbon $date = null): EmploiTemp
    {
        $date = ($date ? $date->copy() : Carbon::now())->startOfDay();
        $dateStr = $date->toDateString();

        $existant = $this->model->newQuery()
            ->where('formateur_id', $formateurId)
            ->where('est_actif', true)
            ->whereDate('date_debut', '<=', $dateStr)
            ->whereDate('date_fin', '>=', $dateStr)
            ->orderByDesc('id')
            ->first();

        if ($existant) {
            return $existant;
        }

        $dateFin = $this->getDateFinAnneeFormation($date);

        return $this->create([
            'titre' => 'Emploi du temps - Du ' . $date->format('d/m/Y'),
            'date_debut' => $dateStr,
            'date_fin' => $dateFin->toDateString(),
            'formateur_id' => $formateurId,
            'annee_formation_id' => app(AnneeFormationService::class)
                ->getOrCreateFromDateInscription($date)
                ->id,
            'est_actif' => true,
        ]);
    }

    /**
     * Clone un emploi du temps existant en un nouvel emploi inactif (est_actif = false)
     * avec ses séances planifiées (est_confirmee = true), sans altérer l'emploi actif en cours.
     *
     * @throws BlException
     */
    public function clonerEmploiTemp(int $emploiTempId, ?Carbon $dateDebut = null): EmploiTemp
    {
        $source = $this->model->newQuery()
            ->with('seancePlannings')
            ->find($emploiTempId);

        if (!$source) {
            throw new BlException(__("Emploi du temps introuvable."));
        }

        return DB::transaction(function () use ($source, $dateDebut) {
            $debut = ($dateDebut ? $dateDebut->copy() : Carbon::now())->startOfDay();
            $fin = $this->getDateFinAnneeFormation($debut);
            $anneeFormation = app(AnneeFormationService::class)->getOrCreateFromDateInscription($debut);

            $suffix = ' (Copie du ' . $debut->format('d/m/Y') . ')';
            $titreBase = trim((string) $source->titre);
            $maxLen = max(1, 255 - mb_strlen($suffix));
            $titre = mb_substr($titreBase, 0, $maxLen) . $suffix;

            $nouveau = $this->create([
                'titre' => $titre,
                'date_debut' => $debut->toDateString(),
                'date_fin' => $fin->toDateString(),
                'formateur_id' => $source->formateur_id,
                'annee_formation_id' => $anneeFormation->id,
                'remarque' => $source->remarque,
                'est_actif' => false,
                'gestion_automatique_absence' => $source->gestion_automatique_absence ?? $this->getDefaultGestionAutomatiqueAbsence(),
            ]);

            $planningService = app(SeancePlanningService::class);
            foreach ($source->seancePlannings as $planning) {
                $planningService->findOrCreatePlanning(
                    $nouveau->id,
                    (int) $planning->groupe_id,
                    (int) $planning->jour_semaine,
                    (string) $planning->code_seance,
                    true,
                    $planning->remarque
                );
            }

            return $nouveau->fresh('seancePlannings');
        });
    }

    /**
     * Active un emploi du temps existant (clôture automatiquement les autres emplois actifs du formateur).
     *
     * @throws BlException
     */
    public function activerEmploiTemp(int $emploiTempId): EmploiTemp
    {
        $emploiTemp = $this->find($emploiTempId);
        if (!$emploiTemp) {
            throw new BlException(__("Emploi du temps introuvable."));
        }

        if (!$emploiTemp->est_actif) {
            $this->update($emploiTemp, ['est_actif' => true]);
            $emploiTemp->refresh();
        }

        return $emploiTemp;
    }
}
