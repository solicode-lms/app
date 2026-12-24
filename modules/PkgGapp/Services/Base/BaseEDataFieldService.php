<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Services\EModelService;

/**
 * Service de base généré par Gapp pour l'entité EDataField.
 *
 * @gapp-version V3
 */
class BaseEDataFieldService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EDataField.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'e_model_id',
        'data_type',
        'default_value',
        'column_name',
        'e_relationship_id',
        'field_order',
        'reference',
        'db_primaryKey',
        'db_nullable',
        'db_unique',
        'calculable',
        'calculable_sql',
        'description',
    ];

    protected array $index_with_relations = ['eModel', 'eRelationship'];
    protected array $booleanFields = ['db_primaryKey', 'db_nullable', 'db_unique', 'calculable'];
    protected array $manyToOneMeta = ['eModel' => 'name', 'eRelationship' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'e_model_id',
        'data_type',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'e_model_id' => 'select',
        'data_type' => 'string',
    ];

    /**
     * Constructeur de BaseEDataFieldService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EDataField());
        $this->title = __('PkgGapp::eDataField.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $eModelService = new EModelService();
        $eModelIds = $this->getAvailableFilterValues('e_model_id');
        $eModels = $eModelService->getByIds($eModelIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::eModel.plural'),
            'e_model_id',
            EModel::class,
            'name',
            $eModels
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::eDataField.data_type')),
            'field' => 'data_type',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::eDataField.calculable')),
            'field' => 'calculable',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EDataField $eDataField, int $limit = 10): array
    {
        $eMetadataCount = $eDataField->eMetadata()->toBase()->count();
        $eMetadataPreview = $eDataField->eMetadata()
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

        return [
            'eMetadata_count' => $eMetadataCount,
            'eMetadata_preview' => $eMetadataPreview,
        ];
    }
}
