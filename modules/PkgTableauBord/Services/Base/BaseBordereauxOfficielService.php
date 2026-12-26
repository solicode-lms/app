<?php
// Gapp v3



namespace Modules\PkgTableauBord\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Module;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgTableauBord\Models\BordereauxOfficiel;

/**
 * Service de base généré par Gapp pour l'entité BordereauxOfficiel.
 *
 * @gapp-version V3
 */
class BaseBordereauxOfficielService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour BordereauxOfficiel.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'module_id',
        'groupe_id',
        'annee_formation_id',
        'nb_apprenants',
        'taux_conformite_calcul',
        'statut',
        'date_scellement',
        'hash_signature',
        'genere_par_user_id',
    ];

    protected array $index_with_relations = ['module', 'groupe', 'anneeFormation', 'genereParUser'];
    protected array $dateTimeFields = ['date_scellement'];
    protected array $manyToOneMeta = ['module' => 'code', 'groupe' => 'code', 'anneeFormation' => 'titre', 'genereParUser' => 'name'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'module_id',
        'groupe_id',
        'annee_formation_id',
        'statut',
        'genere_par_user_id',
    ];

    protected array $inlineFieldTypes = [
        'module_id' => 'select',
        'groupe_id' => 'select',
        'annee_formation_id' => 'select',
        'statut' => 'string',
        'genere_par_user_id' => 'select',
    ];

    /**
     * Constructeur de BaseBordereauxOfficielService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new BordereauxOfficiel());
        $this->title = __('PkgTableauBord::bordereauxOfficiel.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $moduleService = new ModuleService();
        $moduleIds = $this->getAvailableFilterValues('module_id');
        $modules = $moduleService->getByIds($moduleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::module.plural'),
            'module_id',
            Module::class,
            'code',
            $modules
        );

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('groupe_id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprenants::groupe.plural'),
            'groupe_id',
            Groupe::class,
            'code',
            $groupes
        );

        $anneeFormationService = new AnneeFormationService();
        $anneeFormationIds = $this->getAvailableFilterValues('annee_formation_id');
        $anneeFormations = $anneeFormationService->getByIds($anneeFormationIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::anneeFormation.plural'),
            'annee_formation_id',
            AnneeFormation::class,
            'titre',
            $anneeFormations
        );

        $userService = new UserService();
        $userIds = $this->getAvailableFilterValues('genere_par_user_id');
        $users = $userService->getByIds($userIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAutorisation::user.plural'),
            'genere_par_user_id',
            User::class,
            'name',
            $users
        );
    }
}
