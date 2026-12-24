<?php

namespace Modules\PkgGapp\Models;

use Modules\PkgGapp\Models\Base\BaseEMetadataDefinition;

class EMetadataDefinition extends BaseEMetadataDefinition
{
    protected bool $allowReferenceUpdate = false;

    public function generateReference(): string
    {
        return (string) $this->name;
    }
}
