<?php
// Gapp v3



namespace Modules\PkgAutorisation\Services\Base;

use Modules\Core\Models\SysController;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysControllerService;
use Modules\PkgAutorisation\Models\Permission;

/**
 * Service de base généré par Gapp pour l'entité Permission.
 *
 * @gapp-version V3
 */
class BasePermissionService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Permission.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'guard_name',
        'controller_id',
        'reference',
    ];

    protected array $index_with_relations = ['controller', 'features', 'roles'];
    protected array $manyToManyFields = ['features', 'roles'];
    protected array $manyToOneMeta = ['controller' => 'name'];
    protected array $manyToManyMeta = ['features' => 'name', 'roles' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'controller_id',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'controller_id' => 'select',
    ];

    /**
     * Constructeur de BasePermissionService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Permission());
        $this->title = __('PkgAutorisation::permission.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $sysControllerService = new SysControllerService();
        $sysControllerIds = $this->getAvailableFilterValues('controller_id');
        $sysControllers = $sysControllerService->getByIds($sysControllerIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysController.plural'),
            'controller_id',
            SysController::class,
            'name',
            $sysControllers
        );
    }
}
