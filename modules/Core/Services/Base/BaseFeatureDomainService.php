<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\SysModuleService;

/**
 * Service de base généré par Gapp pour l'entité FeatureDomain.
 *
 * @gapp-version V3
 */
class BaseFeatureDomainService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour FeatureDomain.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'slug',
        'description',
        'sys_module_id',
        'reference',
    ];

    protected array $index_with_relations = ['sysModule.sysColor'];
    protected array $manyToOneMeta = ['sysModule' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'sys_module_id',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'sys_module_id' => 'select',
    ];

    /**
     * Constructeur de BaseFeatureDomainService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new FeatureDomain());
        $this->title = __('Core::featureDomain.plural');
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
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(FeatureDomain $featureDomain, int $limit = 10): array
    {
        $featuresCount = $featureDomain->features()->toBase()->count();
        $featuresPreview = $featureDomain->features()
            ->with(['permissions:id,name'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'name', 'description', 'feature_domain_id', 'reference'])
            ->map(static fn ($feature) => [
                'id' => $feature->id,
                'name' => $feature->name,
                'description' => $feature->description,
                'reference' => $feature->reference,
                'permissions' => $feature->permissions->pluck('name')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'features_count' => $featuresCount,
            'features_preview' => $featuresPreview,
        ];
    }
}
