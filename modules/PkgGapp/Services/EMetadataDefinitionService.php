<?php

namespace Modules\PkgGapp\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\App\Traits\GappCommands;
use Modules\PkgGapp\App\Enums\MetadataDefinitionTypeEnum;
use Modules\PkgGapp\App\Enums\MetadataGroupEnum;
use Modules\PkgGapp\App\Enums\MetadataScopeEnum;
use Modules\PkgGapp\Services\Base\BaseEMetadataDefinitionService;

/**
 * Service métier EMetadataDefinition — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class EMetadataDefinitionService extends BaseEMetadataDefinitionService
{
    use GappCommands;

    /**
     * Crée une définition puis exporte les métadonnées hors tests unitaires.
     */
    public function create(array|object $data)
    {
        $entity = parent::create($data);

        if (!app()->runningUnitTests()) {
            $this->metaExport();
        }

        return $entity;
    }

    /**
     * Met à jour la définition (avec régénération de reference si name change) et exporte.
     */
    public function update($idOrItem, array $data)
    {
        $model = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);
        if (!$model) {
            return false;
        }

        $model->fill($data);
        if ($model->isDirty('name')) {
            $model->reference = $model->generateReference();
        }
        $model->save();

        if (!app()->runningUnitTests()) {
            $this->metaExport();
        }

        return $model;
    }

    /**
     * Enrichit les filtres groupe, type et scope avec les valeurs Enum et DB.
     */
    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        $groupeOptions = $this->mergeFilterOptions(
            array_map(static fn ($c) => $c->value, MetadataGroupEnum::cases()),
            $this->getAvailableFilterValues('groupe')
        );
        $typeOptions = $this->mergeFilterOptions(
            array_map(static fn ($c) => ucfirst($c->value), MetadataDefinitionTypeEnum::cases()),
            $this->getAvailableFilterValues('type')
        );
        $scopeOptions = $this->mergeFilterOptions(
            array_map(static fn ($c) => $c->value, MetadataScopeEnum::cases()),
            $this->getAvailableFilterValues('scope')
        );

        foreach ($this->fieldsFilterable as &$filter) {
            if (($filter['field'] ?? null) === 'groupe') {
                $filter['options'] = $groupeOptions;
            }
        }
        unset($filter);

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::eMetadataDefinition.type')),
            'field' => 'type',
            'type' => 'String',
            'options' => $typeOptions,
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::eMetadataDefinition.scope')),
            'field' => 'scope',
            'type' => 'String',
            'options' => $scopeOptions,
        ];
    }

    /**
     * Enrichit la sérialisation avec les informations de guide V3.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $guide = app(MetadataGuideService::class)->getGuideForDefinition($item);

        $data['supported_v3'] = $guide['supported_v3'];
        $data['aide_saisie'] = $guide['aide_saisie'];
        $data['example_value'] = $guide['example_value'];

        return $data;
    }

    /**
     * @param array<int, mixed> $enumValues
     * @param array<int, mixed> $dbValues
     * @return array<int, array{id: string, label: string}>
     */
    protected function mergeFilterOptions(array $enumValues, array $dbValues): array
    {
        $merged = [];
        foreach (array_merge($dbValues, $enumValues) as $val) {
            $str = trim((string) $val);
            if ($str !== '' && !isset($merged[$str])) {
                $merged[$str] = ['id' => $str, 'label' => $str];
            }
        }

        return array_values($merged);
    }
}
