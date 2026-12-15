<?php

namespace Modules\Core\Services;

use Modules\Core\Models\UserPackageParametre;

/**
 * Service générique de persistance des paramètres utilisateur par package (JSON).
 */
class UserPackageParametreService
{
    /**
     * Retourne tous les paramètres d'un utilisateur pour un package donné.
     *
     * @return array<string, mixed>
     */
    public function getParametres(int $userId, string $package): array
    {
        if ($userId <= 0 || $package === '') {
            return [];
        }

        $record = UserPackageParametre::query()
            ->where('user_id', $userId)
            ->where('package', $package)
            ->first();

        return is_array($record?->parametres) ? $record->parametres : [];
    }

    /**
     * Retourne une clé précise des paramètres utilisateur pour un package.
     */
    public function getParametre(int $userId, string $package, string $key, mixed $default = null): mixed
    {
        $params = $this->getParametres($userId, $package);

        return array_key_exists($key, $params) ? $params[$key] : $default;
    }

    /**
     * Fusionne et enregistre des paramètres utilisateur pour un package.
     *
     * @param array<string, mixed> $params
     */
    public function setParametres(int $userId, string $package, array $params): UserPackageParametre
    {
        $existing = $this->getParametres($userId, $package);
        $merged = array_merge($existing, $params);

        return UserPackageParametre::updateOrCreate(
            ['user_id' => $userId, 'package' => $package],
            ['parametres' => $merged]
        );
    }

    /**
     * Supprime les paramètres d'un utilisateur pour un package donné.
     */
    public function clearParametres(int $userId, string $package): void
    {
        UserPackageParametre::query()
            ->where('user_id', $userId)
            ->where('package', $package)
            ->delete();
    }
}
