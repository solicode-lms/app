<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Services\Base\BaseEmploiTempService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Classe EmploiTempService pour gérer la persistance et l'automatisation des emplois du temps.
 */
class EmploiTempService extends BaseEmploiTempService
{
    protected array $index_with_relations = ['formateur', 'anneeFormation'];

    /**
     * Pré-remplit les champs par défaut lors de la création dans le formulaire dynamique.
     */
    public function dataCalcul($data)
    {
        // TODO : il doit déterminer au création de l'objet, Data Calcule pour changement dynamique lord de saisie
        $emploiTemp = parent::dataCalcul($data);

        if (empty($emploiTemp->id)) {
            $now = Carbon::now();
            if (empty($emploiTemp->formateur_id)) {
                $emploiTemp->formateur_id = session('formateur_id') ?? Auth::user()?->formateur?->id;
            }
            if (empty($emploiTemp->annee_formation_id)) {
                $emploiTemp->annee_formation_id = app(AnneeFormationService::class)->getCurrentAnneeFormation()->id;
            }
            if (empty($emploiTemp->date_debut)) {
                $emploiTemp->date_debut = $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            }
            if (empty($emploiTemp->date_fin)) {
                $emploiTemp->date_fin = Carbon::parse($emploiTemp->date_debut)->addDays(4)->toDateString();
            }
            if (empty($emploiTemp->titre)) {
                $emploiTemp->titre = 'Emploi du temps - Semaine du ' . Carbon::parse($emploiTemp->date_debut)->format('d/m/Y');
            }
            if ($emploiTemp->est_actif === null) {
                $emploiTemp->est_actif = true;
            }
        }

        return $emploiTemp;
    }

    /**
     * Valide la cohérence des dates et complète les métadonnées avant création.
     *
     * @throws BlException
     */
    public function beforeCreateRules(array &$data): void
    {
        if (empty($data['formateur_id'])) {
            $data['formateur_id'] = session('formateur_id') ?? Auth::user()?->formateur?->id;
        }

        if (empty($data['formateur_id'])) {
            throw new BlException(__("Un formateur est obligatoire pour créer un emploi du temps."));
        }

        $dateDebut = Carbon::parse($data['date_debut'])->startOfDay();
        $dateFin = Carbon::parse($data['date_fin'])->startOfDay();

        if ($dateDebut->gt($dateFin)) {
            throw new BlException(__("La date de début doit être antérieure ou égale à la date de fin."));
        }

        if (empty($data['annee_formation_id'])) {
            $data['annee_formation_id'] = app(AnneeFormationService::class)
                ->getOrCreateFromDateInscription($dateDebut)
                ->id;
        }

        if (empty($data['titre'])) {
            $data['titre'] = 'Emploi du temps - Semaine du ' . $dateDebut->format('d/m/Y');
        }

        if (!array_key_exists('est_actif', $data)) {
            $data['est_actif'] = true;
        }
    }

    /**
     * Génère automatiquement les séances planifiées (S1, S2, S3) pour les jours ouvrés de la période
     * et pour chaque groupe encadré par le formateur.
     */
    public function afterCreateRules(EmploiTemp $emploiTemp): void
    {
        $this->genererSeancesPlanningPourEmploiTemp($emploiTemp);
    }

    /**
     * Cloisonne les emplois du temps pour le rôle formateur.
     */
    public function allQuery(array $params = [], $query = null): Builder
    {
        $builder = parent::allQuery($params, $query);
        $user = Auth::user();

        if ($user && !$user->hasRole('root') && !$user->hasRole(Role::ADMIN_ROLE) && $user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');
            $formateurId
                ? $builder->where('emploi_temps.formateur_id', (int) $formateurId)
                : $builder->whereRaw('1 = 0');
        }

        return $builder;
    }

    /**
     * Retourne l'emploi du temps actif couvrant une date pour un formateur,
     * ou en crée automatiquement un sur la semaine correspondante.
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

        $lundi = $date->copy()->startOfWeek(Carbon::MONDAY);
        $finSemaine = $date->dayOfWeekIso <= 5
            ? $lundi->copy()->addDays(4)
            : $date->copy()->endOfWeek(Carbon::SUNDAY);

        return $this->create([
            'titre' => 'Emploi du temps - Semaine du ' . $lundi->format('d/m/Y'),
            'date_debut' => $lundi->toDateString(),
            'date_fin' => $finSemaine->toDateString(),
            'formateur_id' => $formateurId,
            'annee_formation_id' => app(AnneeFormationService::class)
                ->getOrCreateFromDateInscription($date)
                ->id,
            'est_actif' => true,
        ]);
    }

    /**
     * Génère de façon idempotente les créneaux SeancePlanning pour un emploi du temps.
     */
    public function genererSeancesPlanningPourEmploiTemp(EmploiTemp $emploiTemp): int
    {
        $formateur = app(FormateurService::class)->find((int) $emploiTemp->formateur_id);
        if (!$formateur) {
            return 0;
        }

        $groupes = $formateur->groupes()->get();
        if ($groupes->isEmpty()) {
            return 0;
        }

        $joursOuvres = $this->extraireJoursOuvres($emploiTemp->date_debut, $emploiTemp->date_fin);
        if (empty($joursOuvres)) {
            return 0;
        }

        $seances = app(SeanceService::class)->getSeances();
        $planningService = app(SeancePlanningService::class);
        $count = 0;

        foreach ($groupes as $groupe) {
            foreach ($joursOuvres as $jourSemaine) {
                foreach ($seances as $seance) {
                    $planningService->findOrCreatePlanning(
                        $emploiTemp->id,
                        $groupe->id,
                        $jourSemaine,
                        $seance['id'],
                        false
                    );
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Extrait les jours ouvrés uniques (1=Lundi .. 5=Vendredi) compris entre deux dates.
     *
     * @return int[]
     */
    protected function extraireJoursOuvres($dateDebut, $dateFin): array
    {
        $cursor = Carbon::parse($dateDebut)->startOfDay();
        $end = Carbon::parse($dateFin)->startOfDay();
        $jours = [];

        while ($cursor->lte($end) && count($jours) < 5) {
            $isoDay = $cursor->dayOfWeekIso;
            if ($isoDay >= 1 && $isoDay <= 5 && !in_array($isoDay, $jours, true)) {
                $jours[] = $isoDay;
            }
            $cursor->addDay();
        }

        sort($jours);

        return $jours;
    }
}
