<?php

namespace Modules\PkgCreationTache\Controllers;

use Modules\PkgCreationTache\App\Requests\TacheRequest;
use Modules\PkgCreationTache\Controllers\Base\BaseTacheController;

class TacheController extends BaseTacheController
{
    /**
     * Crée une tâche en gérant le cas `__abort_creation` (chapitre déjà validé par tous les apprenants).
     */
    public function store(TacheRequest $request)
    {
        $owned = $this->resolveOwnedFormConfig();
        $payload = array_merge($this->prepareMutationPayload($request->validated()), $owned['defaults']);
        $entity = $this->service->create($payload);

        if (!$entity) {
            return response()->json([
                'success' => true,
                'aborted' => true,
                'message' => __('Création ignorée : tous les apprenants ont déjà validé ce chapitre.'),
                'item' => null,
            ]);
        }

        return response()->json($this->appendJobToken([
            'success' => true,
            'message' => __('Core::msg.addSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]),
            'item' => $this->serializeItem($entity),
        ]), 201);
    }
}
