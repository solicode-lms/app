<?php

namespace Modules\PkgEvaluateurs\Services;

use Illuminate\Support\Facades\Hash;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgEvaluateurs\Services\Base\BaseEvaluateurService;

/**
 * Service métier Evaluateur — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class EvaluateurService extends BaseEvaluateurService
{
    /**
     * Crée un évaluateur et provisionne son compte utilisateur (`evaluateur`) si `user_id` est vide.
     *
     * @param  array<string, mixed>|object  $data
     * @return mixed
     */
    public function create(array|object $data)
    {
        $evaluateur = parent::create($data);

        if ($evaluateur && is_null($evaluateur->user_id)) {
            $userService = app(UserService::class);
            $userData = [
                'name' => trim(strtoupper((string) $evaluateur->nom) . ' ' . ucfirst((string) $evaluateur->prenom)),
                'email' => $evaluateur->email,
                'password' => Hash::make('12345678'),
            ];

            $user = $userService->create($userData);
            if ($user) {
                $user->assignRole(Role::EVALUATEUR_ROLE);
                $evaluateur->user_id = $user->id;
                $evaluateur->save();
            }
        }

        return $evaluateur;
    }

    /**
     * Réinitialise le mot de passe du compte utilisateur rattaché à l'évaluateur.
     */
    public function initPassword(int $evaluateurId): bool
    {
        $evaluateur = $this->find($evaluateurId);
        if (!$evaluateur || !$evaluateur->user) {
            return false;
        }

        return (bool) app(UserService::class)->initPassword((int) $evaluateur->user->id);
    }
}
