<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\SysColor;
use Modules\Core\Models\SysModel;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysColorService;
use Modules\Core\Services\SysModuleService;

/**
 * Service de base généré par Gapp pour l'entité SysModel.
 *
 * @gapp-version V3
 */
class BaseSysModelService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SysModel.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'model',
        'sys_module_id',
        'sys_color_id',
        'reference',
        'icone',
        'description',
    ];

    protected array $index_with_relations = ['sysModule.sysColor', 'sysColor'];
    protected array $manyToOneMeta = ['sysModule' => 'name', 'sysColor' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'sys_module_id',
        'sys_color_id',
        'icone',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'sys_module_id' => 'select',
        'sys_color_id' => 'select',
        'icone' => 'string',
    ];

    /**
     * Constructeur de BaseSysModelService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SysModel());
        $this->title = __('Core::sysModel.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $sysModuleService = new SysModuleService();
        $sysModuleIds = $this->getAvailableFilterValues('sys_module_id');
        $sysModules = $sysModuleService->getByIds($sysModuleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysModule.plural'),
            'sys_module_id',
            SysModule::class,
            'name',
            $sysModules
        );

        $sysColorService = new SysColorService();
        $sysColorIds = $this->getAvailableFilterValues('sys_color_id');
        $sysColors = $sysColorService->getByIds($sysColorIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysColor.plural'),
            'sys_color_id',
            SysColor::class,
            'name',
            $sysColors
        );
    }
}
