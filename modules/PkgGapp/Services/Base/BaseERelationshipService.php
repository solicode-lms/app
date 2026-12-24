<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\ERelationship;
use Modules\PkgGapp\Services\EModelService;

/**
 * Service de base généré par Gapp pour l'entité ERelationship.
 *
 * @gapp-version V3
 */
class BaseERelationshipService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour ERelationship.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'name',
        'type',
        'source_e_model_id',
        'target_e_model_id',
        'cascade_on_delete',
        'is_cascade',
        'description',
        'column_name',
        'referenced_table',
        'referenced_column',
        'through',
        'with_column',
        'morph_name',
    ];

    protected array $index_with_relations = ['sourceEModel', 'targetEModel'];
    protected array $booleanFields = ['cascade_on_delete', 'is_cascade'];
    protected array $manyToOneMeta = ['sourceEModel' => 'name', 'targetEModel' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'type',
        'source_e_model_id',
        'target_e_model_id',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'type' => 'string',
        'source_e_model_id' => 'select',
        'target_e_model_id' => 'select',
    ];

    /**
     * Constructeur de BaseERelationshipService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new ERelationship());
        $this->title = __('PkgGapp::eRelationship.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::eRelationship.type')),
            'field' => 'type',
            'type' => 'String',
            'options' => [],
        ];

        $eModelService = new EModelService();
        $eModelIds = $this->getAvailableFilterValues('source_e_model_id');
        $eModels = $eModelService->getByIds($eModelIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::eModel.plural'),
            'source_e_model_id',
            EModel::class,
            'name',
            $eModels
        );

        $eModelService = new EModelService();
        $eModelIds = $this->getAvailableFilterValues('target_e_model_id');
        $eModels = $eModelService->getByIds($eModelIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::eModel.plural'),
            'target_e_model_id',
            EModel::class,
            'name',
            $eModels
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(ERelationship $eRelationship, int $limit = 10): array
    {
        $eDataFieldsCount = $eRelationship->eDataFields()->toBase()->count();
        $eDataFieldsPreview = $eRelationship->eDataFields()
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

        return [
            'eDataFields_count' => $eDataFieldsCount,
            'eDataFields_preview' => $eDataFieldsPreview,
        ];
    }
}
