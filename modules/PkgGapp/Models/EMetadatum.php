<?php

namespace Modules\PkgGapp\Models;

use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Models\Base\BaseEMetadatum;

class EMetadatum extends BaseEMetadatum
{
    protected bool $allowReferenceUpdate = false;

    protected $with = [
        'eModel',
        'eDataField',
        'eMetadataDefinition',
    ];

    public function generateReference(): string
    {
        $objetReference = '';
        if ($this->eDataField !== null) {
            $objetReference = (string) $this->eDataField->reference;
        }
        if ($this->eModel !== null) {
            $objetReference = (string) $this->eModel->reference;
        }

        $defReference = $this->eMetadataDefinition ? (string) $this->eMetadataDefinition->reference : '';

        return $objetReference . '_' . $defReference;
    }

    /**
     * Accesseur pour récupérer dynamiquement la valeur selon le type.
     *
     * @return mixed
     */
    public function getValue()
    {
        if (!$this->eMetadataDefinition) {
            return null;
        }

        $type = ucfirst(strtolower((string) $this->eMetadataDefinition->type));

        return match ($type) {
            FieldTypeEnum::STRING->value => $this->value_string,
            FieldTypeEnum::INTEGER->value => $this->value_integer,
            FieldTypeEnum::FLOAT->value => $this->value_float,
            FieldTypeEnum::BOOLEAN->value => $this->value_boolean,
            FieldTypeEnum::DATE->value => $this->value_date,
            FieldTypeEnum::DATETIME->value => $this->value_datetime,
            FieldTypeEnum::ENUM->value => $this->value_enum,
            FieldTypeEnum::JSON->value => 'JSON',
            FieldTypeEnum::TEXT->value => $this->value_text,
            'Object' => $this->value_text,
            default => null,
        };
    }

    public function __toString()
    {
        return (string) $this->reference . ' : ' . (string) $this->getValue();
    }
}
