<?php

namespace Modules\PkgGapp\Models;

use Modules\PkgGapp\Models\Base\BaseEModel;

class EModel extends BaseEModel
{
    protected bool $allowReferenceUpdate = false;

    protected $with = [
        'ePackage',
    ];

    public function getIcone()
    {
        $iconMetadata = $this->eMetadata()
            ->whereHas('eMetadataDefinition', function ($query) {
                $query->where('reference', 'iconModel');
            })
            ->first();

        return $iconMetadata ? $iconMetadata->value_string : 'fa-table';
    }
}
