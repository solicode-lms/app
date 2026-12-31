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
        $rules['is_rattrapage'] = ['nullable', 'boolean'];

        return $rules;
    }

    /**
     * Prépare et sanitize les données avant la validation.
     */
    protected function prepareForValidation()
    {
        $routeParam = $this->route('realisationTache')
            ?? $this->route('realisation_tache')
            ?? $this->route('id');
        $realisationTacheId = is_object($routeParam) ? $routeParam->getKey() : $routeParam;

        if ($realisationTacheId) {
            $model = RealisationTache::find($realisationTacheId);
            if ($model) {
                $defaults = [];
                foreach ([
                    'tache_id' => $model->tache_id,
                    'realisation_projet_id' => $model->realisation_projet_id,
                    'dateDebut' => $model->dateDebut instanceof \DateTimeInterface
                        ? $model->dateDebut->format('Y-m-d H:i:s')
                        : $model->dateDebut,
                    'cache_nombre_revisions' => $model->cache_nombre_revisions ?? 0,
                    'tache_affectation_id' => $model->tache_affectation_id,
                ] as $field => $fallbackValue) {
                    $val = $this->input($field);
                    if ($val === null || $val === '') {
                        $defaults[$field] = $fallbackValue;
                    }
                }
                if (!empty($defaults)) {
                    $this->merge($defaults);
                }
            }
        }

        parent::prepareForValidation();
    }
}
