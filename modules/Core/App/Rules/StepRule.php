<?php

namespace Modules\Core\App\Rules;

use Illuminate\Contracts\Validation\Rule;

class StepRule implements Rule
{
    public float $step;

    public function __construct(float $step)
    {
        $this->step = $step;
    }

    public function passes($attribute, $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (!is_numeric($value) || $this->step <= 0) {
            return false;
        }

        $quotient = (float) $value / $this->step;

        return abs($quotient - round($quotient)) < 1e-6;
    }

    public function message(): string
    {
        return "La valeur doit être un multiple de {$this->step}.";
    }
}
