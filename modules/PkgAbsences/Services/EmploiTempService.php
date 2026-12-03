<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\Base\BaseEmploiTempService;
use Modules\PkgAbsences\Services\Traits\EmploiTemp\EmploiTempActionsTrait;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Services\AnneeFormationService;

/**
 * Classe EmploiTempService pour gérer la persistance et l'automatisation des emplois du temps.
 *
 * @uses EmploiTempActionsTrait Clôture, auto-création et clonage des emplois du temps
 */
class EmploiTempService extends BaseEmploiTempService
{
    use EmploiTempActionsTrait;

    protected ?int $tableRefreshInterval = 3000;

    /**
     * Valeur par défaut de la gestion automatique d'absence (paramétrable côté Service, non figée en BDD).
     */
    protected bool $defaultGestionAutomatiqueAbsence = true;

    protected array $index_with_relations = ['formateur', 'anneeFormation'];

    public function getDefaultGestionAutomatiqueAbsence(): bool
    {
        return $this->defaultGestionAutomatiqueAbsence;
    }

    public function setDefaultGestionAutomatiqueAbsence(bool $enabled): self
    {
        $this->defaultGestionAutomatiqueAbsence = $enabled;

        return $this;
    }

    /**
     * Résout si la gestion automatique d'absence est active pour un emploi du temps,
     * en utilisant la valeur par défaut du Service lorsque le champ est null en base.
     */
    public function estGestionAutomatiqueActive(EmploiTemp $emploiTemp): bool
    {
        if ($emploiTemp->gestion_automatique_absence === null) {
            return $this->getDefaultGestionAutomatiqueAbsence();
        }

        return (bool) $emploiTemp->gestion_automatique_absence;
    }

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
        $emploiTemp = parent::dataCalcul($data);

        if (empty($emploiTemp->id)) {
            $now = Carbon::now();
            $formateurRestreintId = $this->getFormateurConnecteNonAdminId();
            if ($formateurRestreintId !== null) {
                $emploiTemp->formateur_id = $formateurRestreintId;
            } elseif (empty($emploiTemp->formateur_id)) {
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
            if ($emploiTemp->gestion_automatique_absence === null) {
                $emploiTemp->gestion_automatique_absence = $this->getDefaultGestionAutomatiqueAbsence();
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
        $formateurRestreintId = $this->getFormateurConnecteNonAdminId();
        if ($formateurRestreintId !== null) {
            $data['formateur_id'] = $formateurRestreintId;
        } elseif (empty($data['formateur_id'])) {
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

        if (!array_key_exists('gestion_automatique_absence', $data) || $data['gestion_automatique_absence'] === null) {
            $data['gestion_automatique_absence'] = $this->getDefaultGestionAutomatiqueAbsence();
        } else {
            $data['gestion_automatique_absence'] = (bool) $data['gestion_automatique_absence'];
        }
    }

    /**
     * Clôture les autres emplois du temps actifs uniquement si le nouvel emploi est actif.
     */
    public function afterCreateRules(EmploiTemp $emploiTemp): void
    {
        if ($emploiTemp->est_actif) {
            $this->cloturerAutresEmploisActifs($emploiTemp);

            if ($this->estGestionAutomatiqueActive($emploiTemp)) {
                app(SeanceFormationService::class)->synchroniserSeancesAutomatiques(null, null, (int) $emploiTemp->formateur_id);
            }
        }
    }

    /**
     * Valide la cohérence des dates lors d'une mise à jour.
     *
     * @throws BlException
     */
    public function beforeUpdateRules(array &$data, $id): void
    {
        $formateurRestreintId = $this->getFormateurConnecteNonAdminId();
        if ($formateurRestreintId !== null && array_key_exists('formateur_id', $data)) {
            $data['formateur_id'] = $formateurRestreintId;
        }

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

            if ($this->estGestionAutomatiqueActive($emploiTemp)) {
                app(SeanceFormationService::class)->synchroniserSeancesAutomatiques(null, null, (int) $emploiTemp->formateur_id);
            }
        }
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
     * Retourne l'ID du formateur connecté s'il s'agit d'un profil formateur non-admin/root.
     */
    public function getFormateurConnecteNonAdminId(): ?int
    {
        $user = Auth::user();
        if (
            $user
            && !$user->hasAnyRole(['root', Role::ADMIN_ROLE])
            && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
        ) {
            $id = (int) ($user->formateur?->id ?? session('formateur_id') ?? 0);

            return $id > 0 ? $id : null;
        }

        return null;
    }

    /**
     * Ajoute la permission create-emploiTemp dans le tableau transmis aux vues TableUI (bouton Cloner).
     */
    public function prepareDataForIndexView(array $params = []): array
    {
        $data = parent::prepareDataForIndexView($params);
        $canCreate = Auth::user()?->can('create-emploiTemp') ?? false;
        $data['emploiTemps_permissions']['create-emploiTemp'] = $canCreate;
        $data['emploiTemp_compact_value']['emploiTemps_permissions']['create-emploiTemp'] = $canCreate;

        return $data;
    }
}
