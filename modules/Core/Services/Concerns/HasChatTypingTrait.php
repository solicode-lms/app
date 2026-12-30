<?php

namespace Modules\Core\Services\Concerns;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;

/**
 * Socle partagé de communication temps réel (indicateur « en train d'écrire »,
 * détection d'édition « (modifié) » et formatage horaire WhatsApp-like).
 */
trait HasChatTypingTrait
{
    /**
     * Enregistre ou efface le statut « en train d'écrire » d'un utilisateur sur un fil (TTL 4s).
     */
    protected function markChatTypingStatus(string $channelPrefix, int|string $threadId, User $user, bool $typing): void
    {
        $userId = (int) $user->id;
        $indexKey = $this->chatTypingIndexCacheKey($channelPrefix, $threadId);
        $userKey = $this->chatTypingUserCacheKey($channelPrefix, $threadId, $userId);

        $indexedIds = Cache::get($indexKey, []);
        $indexedIds = is_array($indexedIds)
            ? array_values(array_unique(array_map('intval', $indexedIds)))
            : [];

        if ($typing) {
            Cache::put($userKey, [
                'id' => $userId,
                'name' => $this->resolveChatDisplayName($user),
            ], now()->addSeconds(4));

            if (!in_array($userId, $indexedIds, true)) {
                $indexedIds[] = $userId;
            }
            Cache::put($indexKey, $indexedIds, now()->addMinutes(5));

            return;
        }

        Cache::forget($userKey);
        $remaining = array_values(array_filter($indexedIds, static fn (int $id) => $id !== $userId));
        if (empty($remaining)) {
            Cache::forget($indexKey);
        } else {
            Cache::put($indexKey, $remaining, now()->addMinutes(5));
        }
    }

    /**
     * Retourne les utilisateurs actuellement en train d'écrire (hors utilisateur courant).
     *
     * @return array<int, array{id: int, name: string}>
     */
    protected function getChatActiveTypingUsers(string $channelPrefix, int|string $threadId, User $currentUser): array
    {
        $indexKey = $this->chatTypingIndexCacheKey($channelPrefix, $threadId);
        $indexedIds = Cache::get($indexKey, []);
        if (!is_array($indexedIds) || empty($indexedIds)) {
            return [];
        }

        $stillActiveIds = [];
        $activeUsers = [];

        foreach (array_unique(array_map('intval', $indexedIds)) as $uid) {
            $entry = Cache::get($this->chatTypingUserCacheKey($channelPrefix, $threadId, $uid));
            if (!is_array($entry) || empty($entry['name'])) {
                continue;
            }

            $stillActiveIds[] = $uid;
            if ($uid !== (int) $currentUser->id) {
                $activeUsers[] = [
                    'id' => (int) ($entry['id'] ?? $uid),
                    'name' => (string) $entry['name'],
                ];
            }
        }

        if (count($stillActiveIds) !== count($indexedIds)) {
            if (empty($stillActiveIds)) {
                Cache::forget($indexKey);
            } else {
                Cache::put($indexKey, $stillActiveIds, now()->addMinutes(5));
            }
        }

        return $activeUsers;
    }

    protected function chatTypingIndexCacheKey(string $channelPrefix, int|string $threadId): string
    {
        return "{$channelPrefix}_typing_index_{$threadId}";
    }

    protected function chatTypingUserCacheKey(string $channelPrefix, int|string $threadId, int $userId): string
    {
        return "{$channelPrefix}_typing_{$threadId}_{$userId}";
    }

    protected function resolveChatDisplayName(?User $user): string
    {
        if (!$user) {
            return __('Utilisateur');
        }

        if ($user->relationLoaded('apprenant') ? $user->apprenant : $user->apprenant()->exists()) {
            $apprenant = $user->apprenant;
            if ($apprenant) {
                $fullName = trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? ''));
                if ($fullName !== '') {
                    return $fullName;
                }
            }
        }

        if ($user->relationLoaded('formateur') ? $user->formateur : $user->formateur()->exists()) {
            $formateur = $user->formateur;
            if ($formateur) {
                $fullName = trim(($formateur->nom ?? '') . ' ' . ($formateur->prenom ?? ''));
                if ($fullName !== '') {
                    return $fullName;
                }
            }
        }

        $userName = trim((string) ($user->name ?? ''));

        return $userName !== '' ? $userName : __('Utilisateur');
    }

    /**
     * Retourne le rôle principal lisible d'un utilisateur pour l'affichage dans une bulle.
     *
     * @return array{role: string, label: string}
     */
    protected function resolveChatRoleMeta(?User $user): array
    {
        if (!$user) {
            return ['role' => 'user', 'label' => __('Utilisateur')];
        }

        if ($user->hasAnyRole([Role::ADMIN_FORMATEUR_ROLE])) {
            return ['role' => Role::ADMIN_FORMATEUR_ROLE, 'label' => __('Admin-Formateur')];
        }
        if ($user->hasAnyRole([Role::FORMATEUR_ROLE])) {
            return ['role' => Role::FORMATEUR_ROLE, 'label' => __('Formateur')];
        }
        if ($user->hasRole('root')) {
            return ['role' => 'root', 'label' => __('Super Administrateur')];
        }
        if ($user->hasRole(Role::RESPONSABLE_FORMATION_ROLE)) {
            return ['role' => Role::RESPONSABLE_FORMATION_ROLE, 'label' => __('Responsable de formation')];
        }
        if ($user->hasRole(Role::APPRENANT_ROLE)) {
            return ['role' => Role::APPRENANT_ROLE, 'label' => __('Apprenant')];
        }

        return ['role' => 'user', 'label' => __('Utilisateur')];
    }

    /**
     * Formate la date (Aujourd'hui / Hier / dd/mm/YYYY) et l'heure (HH:ii) d'un message.
     *
     * @return array{date_label: string, time_label: string}
     */
    protected function formatChatDateParts(Carbon|string|null $date): array
    {
        $refDate = $date instanceof Carbon
            ? $date
            : ($date ? Carbon::parse($date) : now());

        $dateLabel = match (true) {
            $refDate->isToday() => __('Aujourd’hui'),
            $refDate->isYesterday() => __('Hier'),
            default => $refDate->format('d/m/Y'),
        };

        return [
            'date_label' => $dateLabel,
            'time_label' => $refDate->format('H:i'),
        ];
    }

    /**
     * Indique si le message a été modifié après sa création.
     */
    protected function isChatMessageEdited(?Carbon $createdAt, ?Carbon $updatedAt): bool
    {
        return $createdAt !== null && $updatedAt !== null && $updatedAt->gt($createdAt);
    }

    /**
     * Retourne un horodatage `updated_at` strictement supérieur à `created_at` (garde 1 seconde).
     */
    protected function nextEditedTimestamp(?Carbon $createdAt): Carbon
    {
        $now = now()->startOfSecond();

        return ($createdAt && $now->lte($createdAt->copy()->startOfSecond()))
            ? $createdAt->copy()->startOfSecond()->addSecond()
            : $now;
    }
}
