<?php

namespace Modules\PkgGapp\Controllers;

use Illuminate\Http\Request;
use Modules\PkgGapp\App\Requests\EDataFieldRequest;
use Modules\PkgGapp\Controllers\Base\BaseEDataFieldController;

/**
 * Contrôleur applicatif EDataField — réservé aux personnalisations métier du développeur.
 *
 * @gapp-version V3
 */
class EDataFieldController extends BaseEDataFieldController
{
    /**
     * Met à jour les attributs et réordonne displayOrder via drag-and-drop.
     *
     * @DynamicPermissionIgnore
     */
    public function updateAttributes(Request $request)
    {
        $this->authorizeAction('update');

        $updatableFields = array_merge($this->service->getFieldsEditable(), ['ordre']);
        $fullRules = (new EDataFieldRequest())->rules();

        $rules = collect($fullRules)
            ->only(array_intersect(array_keys($request->all()), $updatableFields))
            ->toArray();
        $rules['id'] = ['required', 'integer', 'exists:e_data_fields,id'];
        $rules['ordre'] = ['integer'];

        $validated = $request->validate($rules);
        $entity = $this->service->find((int) $validated['id']);
        abort_if(!$entity, 404);
        $this->authorize('update', $entity);

        $dataToUpdate = collect($validated)->only($updatableFields)->toArray();
        if (empty($dataToUpdate)) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune donnée à mettre à jour.',
            ], 422);
        }

        $updated = $this->service->updateOnlyExistanteAttribute($entity->getKey(), $dataToUpdate);

        return response()->json($this->appendJobToken([
            'success' => true,
            'message' => __('Mise à jour réussie.'),
            'entity_id' => $entity->getKey(),
            'item' => $updated ? $this->serializeItem($updated) : null,
        ]));
    }
}
