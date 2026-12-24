<?php

namespace Modules\PkgRealisationProjets\App\Requests;

use Modules\PkgRealisationProjets\App\Requests\Base\BaseLivrablesRealisationRequest;

class LivrablesRealisationRequest extends BaseLivrablesRealisationRequest
{
    /**
     * Règles de validation métier : le lien du livrable doit être une URL valide.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'livrable_id' => 'required',
            'lien' => 'required|url',
            'titre' => 'required|string|max:255',
            'description' => 'nullable|string',
            'realisation_projet_id' => 'required',
        ];
    }
}
