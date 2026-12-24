<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgGapp\Models\EMetadataDefinition;

/**
 * Service de base généré par Gapp pour l'entité EMetadataDefinition.
 *
 * @gapp-version V3
 */
class BaseEMetadataDefinitionService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EMetadataDefinition.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'name',
        'groupe',
        'type',
        'scope',
        'description',
        'default_value',
    ];

    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'groupe',
        'description',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'groupe' => 'string',
        'description' => 'text',
    ];

    /**
     * Constructeur de BaseEMetadataDefinitionService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EMetadataDefinition());
        $this->title = __('PkgGapp::eMetadataDefinition.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::eMetadataDefinition.groupe')),
            'field' => 'groupe',
            'type' => 'String',
            'options' => [],
        ];
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(EMetadataDefinition $eMetadataDefinition, int $limit = 10): array
    {
        $eMetadataCount = $eMetadataDefinition->eMetadata()->toBase()->count();
        $eMetadataPreview = $eMetadataDefinition->eMetadata()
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
