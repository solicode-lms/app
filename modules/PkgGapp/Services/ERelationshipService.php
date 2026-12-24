<?php

namespace Modules\PkgGapp\Services;

use Modules\PkgGapp\App\Enums\RelationshipTypeEnum;
use Modules\PkgGapp\Services\Base\BaseERelationshipService;

/**
 * Service métier ERelationship — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class ERelationshipService extends BaseERelationshipService
{
    /**
     * Enrichit le filtre type avec les cas de RelationshipTypeEnum.
     */
    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        $options = array_map(
            static fn (RelationshipTypeEnum $case) => ['id' => $case->value, 'label' => $case->value],
            RelationshipTypeEnum::cases()
        );

        foreach ($this->fieldsFilterable as &$filter) {
            if (($filter['field'] ?? null) === 'type') {
                $filter['options'] = $options;
            }
        }
        unset($filter);
    }
}
