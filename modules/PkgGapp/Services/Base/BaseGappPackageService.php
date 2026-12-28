<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Service de base généré par Gapp pour l'entité GappPackage.
 *
 * @gapp-version V3
 */
class BaseGappPackageService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/project.yaml';
    public string $modelName = 'gappPackage';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['name', 'gapp_version', 'entities_count', 'full_crud_count', 'custom_count', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour GappPackage.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'gapp_version',
        'entities_count',
        'full_crud_count',
        'custom_count',
        'reference',
    ];

    protected string $labelAttribute = 'name';
    protected array $readOnlyFields = ['gapp_version'];

    protected array $inlineEditableFields = [
        'name',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
    ];

    /**
     * Constructeur de BaseGappPackageService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::gappPackage.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(mixed $gappPackage, int $limit = 10): array
    {
        $parentId = is_object($gappPackage) && method_exists($gappPackage, 'getKey')
            ? (string) $gappPackage->getKey()
            : (string) ($gappPackage['id'] ?? '');

        $gappEntitiesAll = (new GappEntityService())
            ->all()
            ->filter(static fn ($row) => (string) ($row['gapp_package_id'] ?? '') === $parentId)
            ->values();
        $gappEntitiesCount = $gappEntitiesAll->count();
        $gappEntitiesPreview = $gappEntitiesAll
            ->take($limit)
            ->map(static fn ($gappEntity) => [
                'id' => $gappEntity['id'] ?? null,
                'icon' => $gappEntity['icon'] ?? null,
                'name' => $gappEntity['name'] ?? null,
                'table_name' => $gappEntity['table_name'] ?? null,
                'package_name' => $gappEntity['package_name'] ?? null,
                'generation' => $gappEntity['generation'] ?? null,
                'storage_driver' => $gappEntity['storage_driver'] ?? null,
                'gapp_version' => $gappEntity['gapp_version'] ?? null,
                'custom_status' => $gappEntity['custom_status'] ?? null,
                'directives_count' => $gappEntity['directives_count'] ?? null,
                'reference' => $gappEntity['reference'] ?? null,
            ])
            ->values()
            ->all();

        return [
            'gappEntities_count' => $gappEntitiesCount,
            'gappEntities_preview' => $gappEntitiesPreview,
        ];
    }
}
