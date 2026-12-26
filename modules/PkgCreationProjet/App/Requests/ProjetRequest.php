<?php

namespace Modules\PkgCreationProjet\App\Requests;

use Illuminate\Support\Facades\Auth;
use Modules\PkgCreationProjet\App\Requests\Base\BaseProjetRequest;
use Modules\PkgFormation\Models\Formateur;

class ProjetRequest extends BaseProjetRequest
{
    /**
     * Exige un formateur valide (auto-rempli en création pour un formateur scopé,
     * obligatoire à choisir dans la liste pour les rôles root et admin).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['formateur_id'] = $this->isMethod('post')
            ? 'required|integer|exists:formateurs,id'
            : 'sometimes|required|integer|exists:formateurs,id';

        return $rules;
    }

    /**
     * Pré-remplit `formateur_id` avant validation lorsqu'un formateur crée un projet,
     * tout en laissant `root` et `admin` choisir explicitement le formateur.
     */
    protected function prepareForValidation()
    {
        $id = $this->route('projet');
        if (!$id && empty($this->input('formateur_id'))) {
            $user = $this->user() ?: Auth::user();
            $isPrivileged = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['admin', 'root']);
            if ($user && !$isPrivileged) {
                $formateurId = session('formateur_id')
                    ?: Formateur::where('user_id', $user->id)->value('id');
                if ($formateurId) {
                    $this->merge(['formateur_id' => $formateurId]);
                }
            }
        }

        parent::prepareForValidation();
    }
}
