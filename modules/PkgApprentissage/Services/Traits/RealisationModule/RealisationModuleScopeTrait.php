<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationModule;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Services\EtatRealisationModuleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Module;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\ModuleService;

trait RealisationModuleScopeTrait
{
    /**
     * Retourne l'ID apprenant à imposer lorsque l'utilisateur agit comme apprenant,
     * ou null pour les autres rôles.
     */
    public function resolveScopedApprenantId(): ?int
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return null;
        }

        $activeRole = app(ActiveRoleService::class)->getActiveRole($user);
        $isActingAsApprenant = $activeRole === Role::APPRENANT_ROLE
            || (
                $activeRole === null
                && $user->hasRole(Role::APPRENANT_ROLE)
                && !$user->hasAnyRole([
                    Role::RESPONSABLE_FORMATION_ROLE,
                    'root',
                    Role::FORMATEUR_ROLE,
                    Role::ADMIN_FORMATEUR_ROLE,
                    Role::EVALUATEUR_ROLE,
                    Role::SURVEILLANT_GENERAL_ROLE,
                    Role::CHERCHEUR_ROLE,
                ])
            );

        if (!$isActingAsApprenant) {
            return null;
        }

        $apprenantId = $user->apprenant?->id ?? session('apprenant_id');

        return $apprenantId !== null ? (int) $apprenantId : 0;
    }

    /**
     * Restreint les modules aux apprenants actifs et applique l'isolation apprenant.
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        $query = parent::applyOwnershipScope($query);
        $table = $this->model->getTable();

        $query->whereHas('apprenant', function (Builder $apprenantQuery) {
            $apprenantQuery->where('actif', 1);
        });

        $scopedApprenantId = $this->resolveScopedApprenantId();
        if ($scopedApprenantId !== null) {
            $query->where("{$table}.apprenant_id", $scopedApprenantId);
        }

        return $query;
    }

    /**
     * Construit une requête scopée stateless (compatible avec les appels allQuery() et tests).
     */
    public function allQuery(array $params = [], $query = null): Builder
    {
        $query = $query instanceof Builder ? $query : $this->model->newQuery();
        $this->applyOwnershipScope($query);

        $search = trim((string) ($params['search'] ?? ''));
        if ($search !== '') {
            $table = $this->model->getTable();
            $searchable = $this->getFieldsSearchable();
            if (!empty($searchable)) {
                $query->where(function (Builder $q) use ($searchable, $table, $search) {
                    foreach ($searchable as $field) {
                        $q->orWhere("{$table}.{$field}", 'LIKE', "%{$search}%");
                    }
                });
            }
        }

        if (!empty($params['filters']) && is_array($params['filters'])) {
            $this->filter($query, $this->model, $params['filters']);
        }

        return $this->defaultSort($query);
    }

    /**
     * Construit la requête d'export PV / Canevas selon les filtres stateless actifs.
     *
     * @param array<string, mixed> $filters
     */
    public function exportQuery(array $filters = [], string $search = ''): Builder
    {
        $query = $this->applyOwnershipScope($this->model->newQuery());

        if ($search !== '') {
            $table = $this->model->getTable();
            $searchable = $this->getFieldsSearchable();
            if (!empty($searchable)) {
                $query->where(function (Builder $q) use ($searchable, $table, $search) {
                    foreach ($searchable as $field) {
                        $q->orWhere("{$table}.{$field}", 'LIKE', "%{$search}%");
                    }
                });
            }
        }

        if (!empty($filters)) {
            $this->filter($query, $this->model, $filters);
        }

        return $this->defaultSort($query);
    }

    /**
     * Initialise les filtres stateless de RealisationModule sans ViewState.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];
        $scopedApprenantId = $this->resolveScopedApprenantId();

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('Module.Filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgFormation::filiere.plural'),
            'Module.Filiere_id',
            Filiere::class,
            'id',
            'id',
            $filieres,
            "[name='module_id'],[name='Apprenant.groupes.id']",
            route('modules.getData') . ',' . route('groupes.getData'),
            'filiere_id,filiere_id'
        );

        $moduleService = new ModuleService();
        $user = Auth::user();
        if (
            $scopedApprenantId === null
            && $user instanceof User
            && app(ActiveRoleService::class)->hasActiveUiRole($user, Role::FORMATEUR_ROLE)
            && $user->formateurs()->exists()
        ) {
            $formateur = $user->formateurs()->first();
            $moduleIds = Module::whereHas(
                'competences.microCompetences.uniteApprentissages.mobilisationUas.projet',
                function (Builder $query) use ($formateur) {
                    $query->where('formateur_id', $formateur->id);
                }
            )->pluck('id')->all();
        } else {
            $moduleIds = $this->getAvailableFilterValues('module_id');
        }

        $modules = $moduleService->getByIds($moduleIds);
        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::module.plural'),
            'module_id',
            Module::class,
            'code',
            $modules
        );

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('Apprenant.groupes.id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::groupe.plural'),
            'Apprenant.groupes.id',
            Groupe::class,
            'id',
            'id',
            $groupes,
            "[name='apprenant_id']",
            route('apprenants.getData'),
            'groupes.id'
        );

        if ($scopedApprenantId === null && !$this->shouldScopeByOwnership()) {
            $apprenantService = new ApprenantService();
            $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
            $apprenants = $apprenantService->getByIds($apprenantIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::apprenant.plural'),
                'apprenant_id',
                Apprenant::class,
                'nom',
                $apprenants
            );
        }

        $etatService = new EtatRealisationModuleService();
        $etatIds = $this->getAvailableFilterValues('etat_realisation_module_id');
        $etats = $etatService->getByIds($etatIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::etatRealisationModule.plural'),
            'etat_realisation_module_id',
            EtatRealisationModule::class,
            'code',
            $etats
        );
    }

    /**
     * Enrichit la sérialisation JSON pour le rendu ActiveUI sans N+1.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'module',
            'apprenant',
            'etatRealisationModule.sysColor',
            'realisationCompetences.realisationMicroCompetences',
        ]);

        $data = parent::serializeItem($item);
        $baremeRaw = (float) ($item->bareme_cache ?? 0);
        $baremeCalc = $baremeRaw > 0 ? $baremeRaw : 1.0;
        $note = (float) ($item->note_cache ?? 0);

        $drilldownUrl = null;
        if ($item->realisationCompetences->count() === 1) {
            $rc = $item->realisationCompetences->first();
            if ($rc->realisationMicroCompetences->count() === 1) {
                $rmc = $rc->realisationMicroCompetences->first();
                $drilldownUrl = route('realisationMicroCompetences.index', ['modal' => 'show', 'id' => $rmc->id]);
            } else {
                $drilldownUrl = route('realisationCompetences.index', ['modal' => 'show', 'id' => $rc->id]);
            }
        }

        return array_merge($data, [
            'module_label' => (string) ($item->module ?? '—'),
            'apprenant_label' => (string) ($item->apprenant ?? '—'),
            'lecture_pedagogique' => $item->lecture_pedagogique,
            'etat_nom' => $item->etatRealisationModule?->nom ?? '—',
            'etat_color' => $item->etatRealisationModule?->sysColor?->hex ?? '#6c757d',
            'bareme_cache_num' => $baremeRaw,
            'note_sur_40' => $baremeRaw > 0 ? round(($note / $baremeCalc) * 40, 2) : null,
            'note_pourcentage' => $baremeRaw > 0 ? round(($note / $baremeCalc) * 100, 2) : null,
            'has_missing_evaluations' => (float) ($item->bareme_non_evalue_cache ?? 0) > 0,
            'dernier_update_human' => $item->dernier_update
                ? Carbon::parse($item->dernier_update)->diffForHumans()
                : null,
            'drilldown_index_url' => $drilldownUrl,
        ]);
    }
}
