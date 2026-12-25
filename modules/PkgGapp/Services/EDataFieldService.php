<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\App\Traits\GappCommands;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Services\Base\BaseEDataFieldService;

/**
 * Service métier EDataField — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class EDataFieldService extends BaseEDataFieldService
{
    use GappCommands;

    protected static int $gappCommandsSuppressedDepth = 0;

    /**
     * Exécute un bloc en différant les appels automatiques à GappCommands (mode batch Studio).
     */
    public static function withoutGappCommands(callable $callback): mixed
    {
        static::$gappCommandsSuppressedDepth++;

        try {
            return $callback();
        } finally {
            static::$gappCommandsSuppressedDepth = max(0, static::$gappCommandsSuppressedDepth - 1);
        }
    }

    protected static function shouldRunGappCommands(): bool
    {
        return static::$gappCommandsSuppressedDepth === 0 && !app()->runningUnitTests();
    }

    public function create(array|object $data)
    {
        $entity = parent::create($data);

        if ($entity && static::shouldRunGappCommands()) {
            $this->metaSeedByDataFieldReference((string) $entity->reference, true);
            $this->updateGappCrud($entity->eModel);
        }

        return $entity;
    }

    public function destroy($id)
    {
        $record = parent::destroy($id);

        if (static::shouldRunGappCommands()) {
            $this->metaExport();
        }

        return $record;
    }

    public function defaultSort($query)
    {
        return $query->orderBy('displayOrder', 'asc');
    }

    public function all(array $columns = ['*']): \Illuminate\Database\Eloquent\Collection
    {
        if ($columns === ['*']) {
            return $this->model->withScope(
                fn () => $this->applyOwnershipScope(
                    $this->model->newQuery()->withoutGlobalScope('dynamicAttributes')
                )
                    ->select(['id', 'name', 'e_model_id', 'reference'])
                    ->with('eModel:id,name')
                    ->orderBy('e_model_id')
                    ->orderBy('name')
                    ->get()
            );
        }

        return $this->model->withScope(
            fn () => $this->defaultSort($this->applyOwnershipScope($this->model->newQuery()))
                ->with('eModel:id,name')
                ->get($columns)
        );
    }

    public function getByIds(array $ids, array $columns = ['*']): \Illuminate\Support\Collection
    {
        return $this->model->withScope(function () use ($ids, $columns) {
            return $this->model::withoutGlobalScope('dynamicAttributes')
                ->with('eModel:id,name')
                ->whereIn('id', $ids)
                ->get($columns === ['*'] ? ['id', 'name', 'e_model_id'] : $columns);
        });
    }

    public function update($idOrItem, array $data)
    {
        $entity = parent::update($idOrItem, $data);

        if ($entity) {
            $this->updateEntityMetadata($entity, $data);
            if (static::shouldRunGappCommands()) {
                $this->metaSeedByDataFieldReference((string) $entity->reference, true);
                $this->updateGappCrud($entity->eModel);
            }
        }

        return $entity;
    }

    public function updateOnlyExistanteAttribute($idOrItem, array $data)
    {
        $entity = parent::updateOnlyExistanteAttribute($idOrItem, $data);

        if ($entity) {
            $this->updateEntityMetadata($entity, $data);
            if (static::shouldRunGappCommands()) {
                $this->metaSeedByDataFieldReference((string) $entity->reference, true);
                $this->updateGappCrud($entity->eModel);
            }
        }

        return $entity;
    }

    /**
     * Enrichit les filtres avec les types de champs (FieldTypeEnum).
     */
    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        $options = array_map(
            static fn (FieldTypeEnum $case) => ['id' => $case->value, 'label' => $case->value],
            FieldTypeEnum::cases()
        );

        foreach ($this->fieldsFilterable as &$filter) {
            if (($filter['field'] ?? null) === 'data_type') {
                $filter['options'] = $options;
            }
        }
        unset($filter);
    }

    /**
     * Expose displayOrder, ordre, displayInTable, translated_label et custom_ui en V3.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $item->loadMissing(
            'eModel.ePackage',
            'eRelationship.sourceEModel.ePackage',
            'eRelationship.targetEModel.ePackage',
            'eMetadata.eMetadataDefinition'
        );

        $displayOrder = $item->displayOrder ?? $item->getOrder();
        $data['displayOrder'] = $displayOrder !== null ? (int) $displayOrder : null;
        $data['ordre'] = $data['displayOrder'];
        $data['displayInTable'] = (bool) $item->displayInTable;
        $data['translated_label'] = $this->resolveTranslatedLabel($item);
        $data['custom_ui'] = app(CrudCustomizationAnalyzerService::class)->inspectFieldCustomization($item);

        return $data;
    }

    protected function resolveTranslatedLabel(Model $entity): string
    {
        $fieldName = (string) $entity->name;
        $primaryKey = '';
        $fallbackKey = '';

        switch ($entity->data_type) {
            case 'ManyToOne':
                $target = $entity->eRelationship?->targetEModel;
                if ($target && $target->ePackage) {
                    $primaryKey = $target->ePackage->name . '::' . lcfirst($target->name) . '.plural';
                    $fallbackKey = 'Core::msg.' . lcfirst($target->name) . '.plural';
                }
                break;

            case 'HasMany':
                $source = $entity->eRelationship?->sourceEModel;
                if ($source && $source->ePackage) {
                    $primaryKey = $source->ePackage->name . '::' . lcfirst($source->name) . '.plural';
                    $fallbackKey = 'Core::msg.' . lcfirst($source->name) . '.plural';
                }
                break;

            default:
                if ($entity->eModel && $entity->eModel->ePackage) {
                    $primaryKey = $entity->eModel->ePackage->name . '::' . lcfirst($entity->eModel->name) . '.' . $fieldName;
                    $fallbackKey = 'Core::msg.' . $fieldName;
                }
                break;
        }

        if ($primaryKey !== '' && __($primaryKey) !== $primaryKey) {
            return ucfirst((string) __($primaryKey));
        }

        if ($fallbackKey !== '' && __($fallbackKey) !== $fallbackKey) {
            return ucfirst((string) __($fallbackKey));
        }

        return ucfirst(str_replace('_', ' ', $fieldName));
    }

    protected function updateEntityMetadata($entity, array $data): void
    {
        if (array_key_exists('ordre', $data)) {
            $newOrder = max(1, (int) $data['ordre']);
            $this->updateOrCreateMetadata((int) $entity->id, 'displayOrder', $newOrder);
            $this->reorderMetadataDisplayOrder((int) $entity->e_model_id, (int) $entity->id, $newOrder);
        }

        if (array_key_exists('widthColumn', $data)) {
            $this->updateOrCreateMetadata((int) $entity->id, 'widthColumn', $data['widthColumn']);
        }
    }

    protected function updateOrCreateMetadata(int $eDataFieldId, string $reference, mixed $value): void
    {
        $definition = EMetadataDefinition::where('reference', $reference)->first();
        if (!$definition) {
            throw new BlException("La metadata definition '{$reference}' est introuvable.");
        }

        EMetadatum::updateOrCreate(
            [
                'e_data_field_id' => $eDataFieldId,
                'e_metadata_definition_id' => $definition->id,
            ],
            [
                'value_integer' => $value,
            ]
        );
    }

    protected function reorderMetadataDisplayOrder(int $modelId, int $targetId, int $newOrder): void
    {
        $definition = EMetadataDefinition::where('reference', 'displayOrder')->first();
        if (!$definition) {
            throw new BlException("La metadata definition 'displayOrder' est introuvable.");
        }

        $allFields = $this->model::with('eMetadata.eMetadataDefinition')
            ->where('e_model_id', $modelId)
            ->get()
            ->sortBy(static fn ($field) => $field->getOrder() ?? 9999)
            ->values();

        $index = 1;
        $inserted = false;

        foreach ($allFields as $field) {
            if ($index === (int) $newOrder) {
                $this->updateOrCreateMetadata($targetId, 'displayOrder', $index);
                $index++;
                $inserted = true;
            }

            if ((int) $field->id === $targetId) {
                continue;
            }

            $this->updateOrCreateMetadata((int) $field->id, 'displayOrder', $index);
            $index++;
        }

        if (!$inserted) {
            $this->updateOrCreateMetadata($targetId, 'displayOrder', $index);
        }
    }
}
