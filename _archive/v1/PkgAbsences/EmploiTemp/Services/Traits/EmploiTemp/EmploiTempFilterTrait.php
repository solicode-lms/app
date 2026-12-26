<?php

namespace Modules\PkgAbsences\Services\Traits\EmploiTemp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FormateurService;

/**
 * Trait dédié aux filtres FilterUI et au cloisonnement par rôle des emplois du temps.
 */
trait EmploiTempFilterTrait
{
    public function initFieldsFilterable()
    {
        $scopeVariables = $this->viewState->getScopeVariables('emploiTemp');
        $this->fieldsFilterable = [];

        $user = Auth::user();
        $isRootOrAdmin = $user && $user->hasAnyRole(['root', Role::ADMIN_ROLE]);
        $isFormateur = $user && $user->hasRole(Role::FORMATEUR_ROLE) && !$isRootOrAdmin;

        if (!$isFormateur && !array_key_exists('formateur_id', $scopeVariables)) {
            $formateurIds = $this->getAvailableFilterValues('formateur_id');
            $formateurs = app(FormateurService::class)->getByIds($formateurIds);

            if ($formateurs->count() > 0) {
                $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                    __('PkgFormation::formateur.plural'),
                    'formateur_id',
                    Formateur::class,
                    'nom',
                    $formateurs
                );
            }
        }

        if (!array_key_exists('annee_formation_id', $scopeVariables)) {
            $anneeFormationIds = $this->getAvailableFilterValues('annee_formation_id');
            $anneeFormations = app(AnneeFormationService::class)->getByIds($anneeFormationIds);

            if ($anneeFormations->count() > 1) {
                $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                    __('PkgFormation::anneeFormation.plural'),
                    'annee_formation_id',
                    AnneeFormation::class,
                    'titre',
                    $anneeFormations
                );
            }
        }

        $this->fieldsFilterable[] = [
            'label' => 'État',
            'field' => 'etat_actif',
            'type' => 'ManyToOne',
            'options' => [
                ['id' => 'actif', 'label' => 'Actif'],
                ['id' => 'inactif', 'label' => 'Inactif'],
            ],
        ];

        $this->fieldsFilterable[] = [
            'label' => 'Gestion auto',
            'field' => 'gestion_auto',
            'type' => 'ManyToOne',
            'options' => [
                ['id' => 'active', 'label' => 'Active'],
                ['id' => 'manuelle', 'label' => 'Manuelle'],
            ],
        ];
    }

    protected function appliquerCloisonnementEtFiltres(Builder $builder): void
    {
        $user = Auth::user();
        if ($user && !$user->hasRole('root') && !$user->hasRole(Role::ADMIN_ROLE) && $user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');
            $formateurId
                ? $builder->where('emploi_temps.formateur_id', (int) $formateurId)
                : $builder->whereRaw('1 = 0');
        }

        $filterVariables = $this->viewState->getFilterVariables($this->modelName);

        $etatActif = $filterVariables['etat_actif'] ?? null;
        if ($etatActif === 'actif') {
            $builder->where('emploi_temps.est_actif', true);
        } elseif ($etatActif === 'inactif') {
            $builder->where('emploi_temps.est_actif', false);
        }

        $gestionAuto = $filterVariables['gestion_auto'] ?? null;
        if (!empty($gestionAuto) && Schema::hasColumn('emploi_temps', 'gestion_automatique_absence')) {
            $defaultAuto = $this->getDefaultGestionAutomatiqueAbsence();
            if ($gestionAuto === 'active') {
                $builder->where(function (Builder $q) use ($defaultAuto) {
                    $q->where('emploi_temps.gestion_automatique_absence', true);
                    if ($defaultAuto) {
                        $q->orWhereNull('emploi_temps.gestion_automatique_absence');
                    }
                });
            } elseif ($gestionAuto === 'manuelle') {
                $builder->where(function (Builder $q) use ($defaultAuto) {
                    $q->where('emploi_temps.gestion_automatique_absence', false);
                    if (!$defaultAuto) {
                        $q->orWhereNull('emploi_temps.gestion_automatique_absence');
                    }
                });
            }
        }
    }
}
