<?php

namespace Modules\PkgAutorisation\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\PkgAutorisation\Services\Base\BaseProfileService;

/**
 * Service métier Profile — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class ProfileService extends BaseProfileService
{
    public function getFieldsEditable(): array
    {
        $fields = parent::getFieldsEditable();
        if (empty($fields)) {
            return [];
        }

        return array_values(array_unique(array_merge($fields, [
            'old_password',
            'password',
            'password_confirmation',
        ])));
    }

    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $data['old_password'] = '';
        $data['password'] = '';
        $data['password_confirmation'] = '';

        return $data;
    }

    public function edit(int $id)
    {
        $entity = $this->find($id);
        if (!$entity) {
            return null;
        }

        if ($this->shouldScopeByOwnership() && (int) $entity->user_id !== (int) Auth::id()) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à consulter ce profil.");
        }

        return parent::edit($id);
    }

    public function update($idOrItem, array $data)
    {
        $entity = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);

        if ($entity && $this->shouldScopeByOwnership() && (int) $entity->user_id !== (int) Auth::id()) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à modifier ce profil.");
        }

        return DB::transaction(function () use ($idOrItem, $data, $entity) {
            $newPassword = isset($data['password']) && (string) $data['password'] !== ''
                ? (string) $data['password']
                : null;

            if ($newPassword !== null && $entity) {
                $entity->loadMissing('user');
                $user = $entity->user;

                if ($user) {
                    $oldPassword = (string) ($data['old_password'] ?? '');

                    if ($oldPassword === '' || !Hash::check($oldPassword, (string) $user->password)) {
                        throw ValidationException::withMessages([
                            'old_password' => ['L’ancien mot de passe est incorrect.'],
                        ]);
                    }

                    if (trim($newPassword) === '12345678') {
                        throw ValidationException::withMessages([
                            'password' => ['Le nouveau mot de passe ne peut pas être "12345678".'],
                        ]);
                    }

                    if (Hash::check($newPassword, (string) $user->password)) {
                        throw ValidationException::withMessages([
                            'password' => ['Le nouveau mot de passe ne doit pas être identique à l’actuel.'],
                        ]);
                    }

                    $updated = parent::update($idOrItem, $data);

                    $user->password = Hash::make($newPassword);
                    $user->must_change_password = false;
                    $user->save();

                    return $updated;
                }
            }

            return parent::update($idOrItem, $data);
        });
    }
}
