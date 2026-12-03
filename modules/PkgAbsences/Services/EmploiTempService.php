<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Services\Base\BaseEmploiTempService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Services\AnneeFormationService;

/**
 * Classe EmploiTempService pour gérer la persistance et l'automatisation des emplois du temps.
 */
class EmploiTempService extends BaseEmploiTempService
{
    protected array $index_with_relations = ['formateur', 'anneeFormation'];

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
                $emploiTemp->date_debut = $now->toDateString();
            }
            if (empty($emploiTemp->date_fin)) {
                $emploiTemp->date_fin = $this->getDateFinAnneeFormation(Carbon::parse($emploiTemp->date_debut))->toDateString();
            }
            if (empty($emploiTemp->titre)) {
                $emploiTemp->titre = 'Emploi du temps - Du ' . Carbon::parse($emploiTemp->date_debut)->format('d/m/Y');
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

        $dateDebut = !empty($data['date_debut'])
            ? Carbon::parse($data['date_debut'])->startOfDay()
            : Carbon::now()->startOfDay();
        $data['date_debut'] = $dateDebut->toDateString();

        $dateFin = !empty($data['date_fin'])
            ? Carbon::parse($data['date_fin'])->startOfDay()
            : $this->getDateFinAnneeFormation($dateDebut);
        $data['date_fin'] = $dateFin->toDateString();

        if ($dateDebut->gt($dateFin)) {
            throw new BlException(__("La date de début doit être antérieure ou égale à la date de fin."));
        }

        if (empty($data['annee_formation_id'])) {
            $data['annee_formation_id'] = app(AnneeFormationService::class)
                ->getOrCreateFromDateInscription($dateDebut)
                ->id;
        }

        if (empty($data['titre'])) {
            $data['titre'] = 'Emploi du temps - Du ' . $dateDebut->format('d/m/Y');
        }

        if (!array_key_exists('est_actif', $data)) {
            $data['est_actif'] = true;
        }
    }

    /**
     * Clôture les autres emplois du temps actifs uniquement si le nouvel emploi est actif.
     */
    public function afterCreateRules(EmploiTemp $emploiTemp): void
    {
        if ($emploiTemp->est_actif) {
            $this->cloturerAutresEmploisActifs($emploiTemp);
        }
    }

    /**
     * Valide la cohérence des dates lors d'une mise à jour.
     *
     * @throws BlException
     */
    public function beforeUpdateRules(array &$data, $id): void
    {
        $existant = $this->find((int) $id);
        if (!$existant) {
            return;
        }

        if (array_key_exists('date_debut', $data) || array_key_exists('date_fin', $data)) {
            $dateDebut = Carbon::parse($data['date_debut'] ?? $existant->date_debut)->startOfDay();
            $dateFin = Carbon::parse($data['date_fin'] ?? $existant->date_fin)->startOfDay();

            if ($dateDebut->gt($dateFin)) {
                throw new BlException(__("La date de début doit être antérieure ou égale à la date de fin."));
            }
        }
    }

    /**
     * Lorsqu'un emploi du temps passe à l'état actif, clôture les anciens emplois actifs du formateur.
     */
    public function afterUpdateRules(EmploiTemp $emploiTemp, $id): void
    {
        if ($emploiTemp->est_actif) {
            $this->cloturerAutresEmploisActifs($emploiTemp);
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

            $this->update($ancien, [
                'date_fin' => $dateFin,
                'est_actif' => false,
            ]);
        }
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
}
