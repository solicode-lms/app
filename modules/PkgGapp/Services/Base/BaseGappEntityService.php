<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;
use Modules\PkgGapp\Services\GappAppliedDirectiveService;
use Modules\PkgGapp\Services\GappAttributeService;
use Modules\PkgGapp\Services\GappPackageService;
use Modules\PkgGapp\Services\GappRelationService;

/**
 * Service de base généré par Gapp pour l'entité GappEntity.
 *
 * @gapp-version V3
 */
class BaseGappEntityService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/entities';
    public string $modelName = 'gappEntity';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['gapp_package_id', 'icon', 'name', 'table_name', 'package_name', 'generation', 'storage_driver', 'gapp_version', 'custom_status', 'directives_count', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour GappEntity.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'gapp_package_id',
        'icon',
        'name',
        'table_name',
        'package_name',
        'generation',
        'storage_driver',
        'gapp_version',
        'custom_status',
        'directives_count',
        'reference',
    ];

    protected array $index_with_relations = ['gappPackage'];
    protected array $manyToOneMeta = ['gappPackage' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'icon',
        'name',
        'table_name',
        'package_name',
        'generation',
        'storage_driver',
    ];

    protected array $inlineFieldTypes = [
        'icon' => 'string',
        'name' => 'string',
        'table_name' => 'string',
        'package_name' => 'string',
        'generation' => 'string',
        'storage_driver' => 'string',
    ];

    /**
     * Constructeur de BaseGappEntityService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::gappEntity.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $gappPackageService = new GappPackageService();
        $gappPackageIds = $this->getAvailableFilterValues('gapp_package_id');
        $gappPackages = $gappPackageService->getByIds($gappPackageIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::gappPackage.plural'),
            'gapp_package_id',
            null,
            'name',
            $gappPackages
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappEntity.package_name')),
            'field' => 'package_name',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappEntity.generation')),
            'field' => 'generation',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappEntity.storage_driver')),
            'field' => 'storage_driver',
            'type' => 'String',
            'options' => [],
        ];
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(mixed $gappEntity, int $limit = 10): array
    {
        $parentId = is_object($gappEntity) && method_exists($gappEntity, 'getKey')
            ? (string) $gappEntity->getKey()
            : (string) ($gappEntity['id'] ?? '');

        $gappAttributesAll = (new GappAttributeService())
            ->all()
            ->filter(static fn ($row) => (string) ($row['gapp_entity_id'] ?? '') === $parentId)
            ->values();
        $gappAttributesCount = $gappAttributesAll->count();
        $gappAttributesPreview = $gappAttributesAll
            ->take($limit)
            ->map(static fn ($gappAttribute) => [
                'id' => $gappAttribute['id'] ?? null,
                'ordre' => $gappAttribute['ordre'] ?? null,
                'name' => $gappAttribute['name'] ?? null,
                'data_type' => $gappAttribute['data_type'] ?? null,
                'calculable_sql' => $gappAttribute['calculable_sql'] ?? null,
                'description' => $gappAttribute['description'] ?? null,
                'directives_count' => $gappAttribute['directives_count'] ?? null,
                'reference' => $gappAttribute['reference'] ?? null,
                'table_visible' => (bool) ($gappAttribute['table_visible'] ?? false),
                'in_form' => (bool) ($gappAttribute['in_form'] ?? false),
                'sortable' => (bool) ($gappAttribute['sortable'] ?? false),
                'filterable' => (bool) ($gappAttribute['filterable'] ?? false),
                'required' => (bool) ($gappAttribute['required'] ?? false),
                'db_nullable' => (bool) ($gappAttribute['db_nullable'] ?? false),
                'calculable' => (bool) ($gappAttribute['calculable'] ?? false),
            ])
            ->values()
            ->all();

        $gappRelationsAll = (new GappRelationService())
            ->all()
            ->filter(static fn ($row) => (string) ($row['gapp_entity_id'] ?? '') === $parentId)
            ->values();
        $gappRelationsCount = $gappRelationsAll->count();
        $gappRelationsPreview = $gappRelationsAll
            ->take($limit)
            ->map(static fn ($gappRelation) => [
                'id' => $gappRelation['id'] ?? null,
                'key' => $gappRelation['key'] ?? null,
                'type' => $gappRelation['type'] ?? null,
                'target' => $gappRelation['target'] ?? null,
                'column_name' => $gappRelation['column_name'] ?? null,
                'through' => $gappRelation['through'] ?? null,
                'display' => $gappRelation['display'] ?? null,
                'directives_count' => $gappRelation['directives_count'] ?? null,
                'reference' => $gappRelation['reference'] ?? null,
            ])
            ->values()
            ->all();

        $gappAppliedDirectivesAll = (new GappAppliedDirectiveService())
            ->all()
            ->filter(static fn ($row) => (string) ($row['gapp_entity_id'] ?? '') === $parentId)
            ->values();
        $gappAppliedDirectivesCount = $gappAppliedDirectivesAll->count();
        $gappAppliedDirectivesPreview = $gappAppliedDirectivesAll
            ->take($limit)
            ->map(static fn ($gappAppliedDirective) => [
                'id' => $gappAppliedDirective['id'] ?? null,
                'scope' => $gappAppliedDirective['scope'] ?? null,
                'target_key' => $gappAppliedDirective['target_key'] ?? null,
                'value' => $gappAppliedDirective['value'] ?? null,
                'reference' => $gappAppliedDirective['reference'] ?? null,
                'is_implemented' => (bool) ($gappAppliedDirective['is_implemented'] ?? false),
            ])
            ->values()
            ->all();

        return [
            'gappAttributes_count' => $gappAttributesCount,
            'gappAttributes_preview' => $gappAttributesPreview,
            'gappRelations_count' => $gappRelationsCount,
            'gappRelations_preview' => $gappRelationsPreview,
            'gappAppliedDirectives_count' => $gappAppliedDirectivesCount,
            'gappAppliedDirectives_preview' => $gappAppliedDirectivesPreview,
        ];
    }
}
