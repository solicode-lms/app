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
 * Trait dédié au filtrage stateless V3 et au cloisonnement par rôle des emplois du temps.
 */
trait EmploiTempFilterTrait
{
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $user = Auth::user();
        $isRootOrAdmin = $user && $user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE, Role::SURVEILLANT_GENERAL_ROLE]);
        $isFormateur = $user && $user->hasRole(Role::FORMATEUR_ROLE) && !$isRootOrAdmin;

        if (!$isFormateur) {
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

    /**
     * Cloisonne les emplois du temps pour le rôle formateur de façon stateless (`Base3Service`).
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if (!$user || $user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE, Role::SURVEILLANT_GENERAL_ROLE])) {
            return $query;
        }

        if ($user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id ?? session('formateur_id');

            return $formateurId
                ? $query->where('emploi_temps.formateur_id', (int) $formateurId)
                : $query->whereRaw('1 = 0');
        }

        return parent::applyOwnershipScope($query);
    }

    /**
     * Intercepte les filtres virtuels (`etat_actif`, `gestion_auto`) avant `parent::filter()`.
     */
    public function filter(Builder $builder, $model, array $filterVariables): void
    {
        $etatActif = $filterVariables['etat_actif'] ?? null;
        $gestionAuto = $filterVariables['gestion_auto'] ?? null;

        unset($filterVariables['etat_actif'], $filterVariables['gestion_auto']);

        parent::filter($builder, $model, $filterVariables);

        if ($etatActif === 'actif') {
            $builder->where('emploi_temps.est_actif', true);
        } elseif ($etatActif === 'inactif') {
            $builder->where('emploi_temps.est_actif', false);
        }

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
