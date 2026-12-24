<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;
use Modules\PkgGapp\Services\EPackageService;

/**
 * Service de base généré par Gapp pour l'entité EModel.
 *
 * @gapp-version V3
 */
class BaseEModelService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EModel.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'name',
        'table_name',
        'icon',
        'is_pivot_table',
        'description',
        'e_package_id',
    ];

    protected array $index_with_relations = ['ePackage'];
    protected array $booleanFields = ['is_pivot_table'];
    protected array $manyToOneMeta = ['ePackage' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'e_package_id',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'e_package_id' => 'select',
    ];

    /**
     * Constructeur de BaseEModelService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EModel());
        $this->title = __('PkgGapp::eModel.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $ePackageService = new EPackageService();
        $ePackageIds = $this->getAvailableFilterValues('e_package_id');
        $ePackages = $ePackageService->getByIds($ePackageIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::ePackage.plural'),
            'e_package_id',
            EPackage::class,
            'name',
            $ePackages
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EModel $eModel, int $limit = 10): array
    {
        $eDataFieldsCount = $eModel->eDataFields()->toBase()->count();
        $eDataFieldsPreview = $eModel->eDataFields()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'name', 'e_model_id', 'data_type', 'default_value', 'column_name', 'e_relationship_id', 'field_order', 'reference', 'db_primaryKey', 'db_nullable', 'db_unique', 'calculable', 'calculable_sql', 'description'])
            ->map(static fn ($eDataField) => [
                'id' => $eDataField->id,
                'name' => $eDataField->name,
                'data_type' => $eDataField->data_type,
                'default_value' => $eDataField->default_value,
                'column_name' => $eDataField->column_name,
                'field_order' => $eDataField->field_order,
                'reference' => $eDataField->reference,
                'calculable_sql' => $eDataField->calculable_sql,
                'description' => $eDataField->description,
                'db_primaryKey' => (bool) $eDataField->db_primaryKey,
                'db_nullable' => (bool) $eDataField->db_nullable,
                'db_unique' => (bool) $eDataField->db_unique,
                'calculable' => (bool) $eDataField->calculable,
            ])
            ->values()
            ->all();

        $eMetadataCount = $eModel->eMetadata()->toBase()->count();
        $eMetadataPreview = $eModel->eMetadata()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'value_boolean', 'value_string', 'value_integer', 'value_float', 'value_date', 'value_datetime', 'value_enum', 'value_json', 'value_text', 'e_model_id', 'e_data_field_id', 'e_metadata_definition_id'])
            ->map(static fn ($eMetadatum) => [
                'id' => $eMetadatum->id,
                'reference' => $eMetadatum->reference,
                'value_string' => $eMetadatum->value_string,
                'value_integer' => $eMetadatum->value_integer,
                'value_float' => $eMetadatum->value_float,
                'value_enum' => $eMetadatum->value_enum,
                'value_json' => $eMetadatum->value_json,
                'value_text' => $eMetadatum->value_text,
                'value_boolean' => (bool) $eMetadatum->value_boolean,
                'value_date' => $eMetadatum->value_date
                    ? Carbon::parse($eMetadatum->value_date)->format('Y-m-d H:i')
                    : null,
                'value_datetime' => $eMetadatum->value_datetime
                    ? Carbon::parse($eMetadatum->value_datetime)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $sourceERelationshipsCount = $eModel->sourceERelationships()->toBase()->count();
        $sourceERelationshipsPreview = $eModel->sourceERelationships()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'name', 'type', 'source_e_model_id', 'target_e_model_id', 'cascade_on_delete', 'is_cascade', 'description', 'column_name', 'referenced_table', 'referenced_column', 'through', 'with_column', 'morph_name'])
            ->map(static fn ($eRelationship) => [
                'id' => $eRelationship->id,
                'reference' => $eRelationship->reference,
                'name' => $eRelationship->name,
                'type' => $eRelationship->type,
                'description' => $eRelationship->description,
                'column_name' => $eRelationship->column_name,
                'referenced_table' => $eRelationship->referenced_table,
                'referenced_column' => $eRelationship->referenced_column,
                'through' => $eRelationship->through,
                'with_column' => $eRelationship->with_column,
                'morph_name' => $eRelationship->morph_name,
                'cascade_on_delete' => (bool) $eRelationship->cascade_on_delete,
                'is_cascade' => (bool) $eRelationship->is_cascade,
            ])
            ->values()
            ->all();

        $targetERelationshipsCount = $eModel->targetERelationships()->toBase()->count();
        $targetERelationshipsPreview = $eModel->targetERelationships()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'reference', 'name', 'type', 'source_e_model_id', 'target_e_model_id', 'cascade_on_delete', 'is_cascade', 'description', 'column_name', 'referenced_table', 'referenced_column', 'through', 'with_column', 'morph_name'])
            ->map(static fn ($eRelationship) => [
                'id' => $eRelationship->id,
                'reference' => $eRelationship->reference,
                'name' => $eRelationship->name,
                'type' => $eRelationship->type,
                'description' => $eRelationship->description,
                'column_name' => $eRelationship->column_name,
                'referenced_table' => $eRelationship->referenced_table,
                'referenced_column' => $eRelationship->referenced_column,
                'through' => $eRelationship->through,
                'with_column' => $eRelationship->with_column,
                'morph_name' => $eRelationship->morph_name,
                'cascade_on_delete' => (bool) $eRelationship->cascade_on_delete,
                'is_cascade' => (bool) $eRelationship->is_cascade,
            ])
            ->values()
            ->all();

        return [
            'eDataFields_count' => $eDataFieldsCount,
            'eDataFields_preview' => $eDataFieldsPreview,
            'eMetadata_count' => $eMetadataCount,
            'eMetadata_preview' => $eMetadataPreview,
            'sourceERelationships_count' => $sourceERelationshipsCount,
            'sourceERelationships_preview' => $sourceERelationshipsPreview,
            'targetERelationships_count' => $targetERelationshipsCount,
            'targetERelationships_preview' => $targetERelationshipsPreview,
        ];
    }
}
