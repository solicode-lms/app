<?php

namespace Modules\PkgCompetences\App\Requests;

use Illuminate\Validation\Rule;
use Modules\PkgCompetences\App\Enums\TypeChapitreEnum;
use Modules\PkgCompetences\App\Requests\Base\BaseChapitreRequest;

class ChapitreRequest extends BaseChapitreRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('type_chapitre') && ($this->input('type_chapitre') === null || $this->input('type_chapitre') === '')) {
            $this->merge(['type_chapitre' => TypeChapitreEnum::DEFAULT]);
        }
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'type_chapitre' => ['nullable', 'string', Rule::in(TypeChapitreEnum::values())],
        ]);
    }
}
