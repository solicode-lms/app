<?php

namespace Modules\PkgRealisationTache\App\Requests;

use Modules\PkgRealisationTache\App\Requests\Base\BaseRealisationTacheRequest;
use Modules\PkgRealisationTache\Models\RealisationTache;

class RealisationTacheRequest extends BaseRealisationTacheRequest
{
    /**
     * Règles de validation de la demande,
     * en fusionnant celles du parent et en ajustant 'note'.
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $routeParam = $this->route('realisationTache')
            ?? $this->route('realisation_tache')
            ?? $this->route('id');
        $realisationTacheId = is_object($routeParam) ? $routeParam->getKey() : $routeParam;

        $model = $realisationTacheId
            ? RealisationTache::with('tache')->find($realisationTacheId)
            : null;

        $maxNote = $model?->tache?->note;

        $noteRules = ['nullable', 'numeric', 'min:0'];
        if ($maxNote !== null) {
            $noteRules[] = 'max:' . $maxNote;
        }
        $rules['note'] = $noteRules;

        return $rules;
    }

    /**
     * Prépare et sanitize les données avant la validation.
     */
    protected function prepareForValidation()
    {
        parent::prepareForValidation();
    }
}
