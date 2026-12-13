<?php

namespace Modules\PkgCompetences\App\Requests;

use Illuminate\Validation\Rule;
use Modules\PkgCompetences\App\Enums\TypeUaEnum;
use Modules\PkgCompetences\App\Requests\Base\BaseUniteApprentissageRequest;

class UniteApprentissageRequest extends BaseUniteApprentissageRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('type_ua') && ($this->input('type_ua') === null || $this->input('type_ua') === '')) {
            $this->merge(['type_ua' => TypeUaEnum::DEFAULT]);
        }
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'type_ua' => ['nullable', 'string', Rule::in(TypeUaEnum::values())],
        ]);
    }
}
