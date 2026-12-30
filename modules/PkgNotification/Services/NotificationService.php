<?php

namespace Modules\PkgNotification\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Models\Notification;
use Modules\PkgNotification\Services\Base\BaseNotificationService;
use Modules\PkgWidgets\Services\GroupeDashboardConfigService;

/**
 * Service métier Notification — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class NotificationService extends BaseNotificationService
{
    public const PARAM_PACKAGE = 'PkgNotification';
    public const PARAM_SOUND_MODE = 'sound_mode';
    public const PARAM_SOUND_VOLUME = 'sound_volume';
    public const DEFAULT_SOUND_VOLUME = 100;
    public const CACHE_USER_FEED_VERSION_PREFIX = 'pkg_notif:feed_v:user:';
    public const CACHE_GROUP_SOUND_VERSION_KEY = 'pkg_notif:feed_v:group_sound';
    public const SOUND_MODE_ALL = 'all';
    public const SOUND_MODE_PRIORITY_ONLY = 'priority_only';
    public const SOUND_MODE_MUTED = 'muted';
    public const VALID_SOUND_MODES = [
        self::SOUND_MODE_ALL,
        self::SOUND_MODE_PRIORITY_ONLY,
        self::SOUND_MODE_MUTED,
    ];
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';

    /** @var array<string, bool> */
    protected static array $requestDedupKeys = [];
    protected static ?bool $cachedHasSoundColumns = null;
    /**
     * Ne pas rechercher sur la colonne JSON `data`.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'user_id',
        'title',
        'message',
        'is_read',
        'type',
        'sent_at',
    ];

    /**
     * Calculs dynamiques sur l'entité Notification.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $notification = parent::dataCalcul($data);
        if (array_key_exists('is_read', $notification)) {
            $notification['is_read'] = (bool) $notification['is_read'];
        }

        return $notification;
    }

    /**
     * Expose le lien d'action éventuel (`data_lien`), la date relative (`sent_at_human`)
     * et les indicateurs de priorité sonore.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $rawData = is_array($item->data) ? $item->data : [];
        $sentAt = $item->sent_at ? Carbon::parse($item->sent_at) : null;
        $priority = (string) ($item->priority ?? self::PRIORITY_NORMAL);
        $isSoundAlert = (bool) ($item->is_sound_alert ?? false);

        $data['data_lien'] = !empty($rawData['lien']) && is_string($rawData['lien']) ? $rawData['lien'] : null;
        $data['sent_at_human'] = $sentAt ? $sentAt->diffForHumans() : null;
        $data['priority'] = $priority !== '' ? $priority : self::PRIORITY_NORMAL;
        $data['is_sound_alert'] = $isSoundAlert;
        $data['is_priority'] = $isSoundAlert || $data['priority'] === self::PRIORITY_HIGH;

        return $data;
    }

    /**
     * Indique si les colonnes de priorité sonore sont déjà migrées sur `notifications`.
     */
    protected function hasSoundColumns(): bool
    {
        if (self::$cachedHasSoundColumns !== null) {
            return self::$cachedHasSoundColumns;
        }

        try {
            $exists = Schema::hasColumn('notifications', 'priority')
                && Schema::hasColumn('notifications', 'is_sound_alert');
            if ($exists) {
                self::$cachedHasSoundColumns = true;
            }

            return $exists;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Envoie une notification à un utilisateur.
     */
    public function sendNotification(
        int $userId,
        string $title,
        string $message,
        array $data = [],
        ?string $type = null,
        string $priority = self::PRIORITY_NORMAL,
        ?bool $isSoundAlert = null
    ) {
        $normalizedPriority = $priority === self::PRIORITY_HIGH ? self::PRIORITY_HIGH : self::PRIORITY_NORMAL;
        if ($isSoundAlert === null) {
            $isSoundAlert = $normalizedPriority === self::PRIORITY_HIGH
                || in_array($type, [
                    NotificationType::FEEDBACK_FORMATEUR->value,
                    NotificationType::TACHE_REJETEE->value,
                    NotificationType::LIVE_CODING->value,
                    NotificationType::COMMENTAIRE_TACHE->value,
                    NotificationType::REVISION_TACHE->value,
                    NotificationType::ACCOMPAGNEMENT_TRAITE->value,
                    NotificationType::BESOIN_AIDE->value,
                    NotificationType::ABSENCE_SIGNALEE->value,
                    NotificationType::RATTRAPAGE->value,
                ], true);
        }

        $payload = [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => empty($data) ? null : $data,
            'sent_at' => now(),
        ];

        $hasSoundColumns = $this->hasSoundColumns();
        if ($hasSoundColumns) {
            $payload['priority'] = $normalizedPriority;
            $payload['is_sound_alert'] = (bool) $isSoundAlert;
        }

        $notification = $this->create($payload);

        if ($hasSoundColumns && $notification) {
            $needsPrioritySync = ($notification->priority ?? null) !== $normalizedPriority
                || (bool) ($notification->is_sound_alert ?? false) !== (bool) $isSoundAlert;
            if ($needsPrioritySync) {
                $notification->forceFill([
                    'priority' => $normalizedPriority,
                    'is_sound_alert' => (bool) $isSoundAlert,
                ])->saveQuietly();
            }
        }

        return $notification;
    }

    /**
     * Construit le lien direct vers la modale d'une RealisationTache sans dépendre d'une route manquante.
     */
    public static function realisationTacheLink(int $realisationTacheId): string
    {
        return \Illuminate\Support\Facades\Route::has('realisationTaches.index')
            ? route('realisationTaches.index', ['modal' => 'edit', 'id' => $realisationTacheId])
            : '/admin/PkgRealisationTache/realisationTaches';
    }

    /**
     * Réinitialise le cache mémoire de déduplication (utile entre deux cas de test).
     */
    public static function clearRequestDeduplication(): void
    {
        self::$requestDedupKeys = [];
    }

    /**
     * Envoie une notification à un apprenant de façon sûre (sans auto-notification,
     * sans exception bloquante et avec déduplication optionnelle dans la requête).
     */
    public function notifyLearnerSafe(
        ?int $userId,
        string $title,
        string $message,
        array $data = [],
        ?string $type = null,
        string $priority = self::PRIORITY_NORMAL,
        ?bool $isSoundAlert = null,
        ?string $dedupKey = null
    ): ?Notification {
        if (!$userId || $userId <= 0) {
            return null;
        }

        if (Auth::check() && (int) Auth::id() === (int) $userId) {
            return null;
        }

        if ($dedupKey !== null && $dedupKey !== '') {
            if (isset(self::$requestDedupKeys[$dedupKey])) {
                return null;
            }
            self::$requestDedupKeys[$dedupKey] = true;
        }

        try {
            $notification = $this->sendNotification(
                (int) $userId,
                $title,
                $message,
                $data,
                $type,
                $priority,
                $isSoundAlert
            );

            return $notification instanceof Notification ? $notification : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Notifie l'apprenant pour un fil de chat de tâche (1 notification par conversation non lue,
     * mise à jour avec compteur si un message précédent n'a pas encore été lu).
     */
    public function notifyTaskChatThreadSafe(
        ?int $userId,
        int $realisationTacheId,
        string $taskTitle,
        string $excerpt,
        string $link
    ): ?Notification {
        if (!$userId || $userId <= 0 || $realisationTacheId <= 0) {
            return null;
        }

        if (Auth::check() && (int) Auth::id() === (int) $userId) {
            return null;
        }

        try {
            $existing = $this->newQuery()
                ->where('user_id', (int) $userId)
                ->where('is_read', false)
                ->where('type', NotificationType::COMMENTAIRE_TACHE->value)
                ->orderByDesc('id')
                ->get()
                ->first(static fn (Notification $n): bool => (int) ($n->data['realisationTache'] ?? 0) === $realisationTacheId);

            if ($existing instanceof Notification) {
                $rawData = is_array($existing->data) ? $existing->data : [];
                $nextCount = max(1, (int) ($rawData['unread_messages_count'] ?? 1)) + 1;
                $nextData = array_merge($rawData, [
                    'lien' => $link,
                    'realisationTache' => $realisationTacheId,
                    'unread_messages_count' => $nextCount,
                ]);

                $existing->forceFill([
                    'title' => __(':count nouveaux messages dans le chat : :titre', [
                        'count' => $nextCount,
                        'titre' => $taskTitle,
                    ]),
                    'message' => $excerpt,
                    'data' => $nextData,
                    'sent_at' => now(),
                ])->save();
                self::bumpUserFeedVersion((int) $userId);

                return $existing->fresh() ?? $existing;
            }

            $created = $this->sendNotification(
                (int) $userId,
                __('Nouveau message dans le chat : :titre', ['titre' => $taskTitle]),
                $excerpt,
                [
                    'lien' => $link,
                    'realisationTache' => $realisationTacheId,
                    'unread_messages_count' => 1,
                ],
                NotificationType::COMMENTAIRE_TACHE->value,
                self::PRIORITY_HIGH,
                true
            );

            return $created instanceof Notification ? $created : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Notifie le formateur lorsqu'un apprenant passe une tâche en « Besoin d'aide ».
     * Si une notification non lue existe déjà pour cette même tâche, elle est mise à jour en place
     * sans créer de doublon.
     */
    public function notifyTrainerBesoinAideSafe(
        ?int $trainerUserId,
        int $tacheId,
        string $taskTitle,
        int $realisationTacheId,
        int $apprenantId,
        string $apprenantNom,
        ?int $affectationProjetId = null
    ): ?Notification {
        if (!$trainerUserId || $trainerUserId <= 0 || $tacheId <= 0 || $realisationTacheId <= 0) {
            return null;
        }

        if (Auth::check() && (int) Auth::id() === (int) $trainerUserId) {
            return null;
        }

        $cleanNom = trim($apprenantNom) !== '' ? trim($apprenantNom) : __('Un apprenant');
        $cleanTitle = trim($taskTitle) !== '' ? trim($taskTitle) : __('Tâche');

        try {
            $existing = $this->newQuery()
                ->where('user_id', (int) $trainerUserId)
                ->where('is_read', false)
                ->where('type', NotificationType::BESOIN_AIDE->value)
                ->orderByDesc('id')
                ->get()
                ->first(static fn (Notification $n): bool => (int) ($n->data['tache_id'] ?? 0) === $tacheId);

            if ($existing instanceof Notification) {
                $rawData = is_array($existing->data) ? $existing->data : [];
                $apprenants = is_array($rawData['apprenants'] ?? null) ? $rawData['apprenants'] : [];
                $rtIds = is_array($rawData['realisation_tache_ids'] ?? null) ? $rawData['realisation_tache_ids'] : [];
                $affIds = is_array($rawData['affectation_projet_ids'] ?? null) ? $rawData['affectation_projet_ids'] : [];

                if (!empty($rawData['affectation_projet_id'])) {
                    $affIds[] = (int) $rawData['affectation_projet_id'];
                }
                if ($affectationProjetId !== null && $affectationProjetId > 0) {
                    $affIds[] = (int) $affectationProjetId;
                }
                $affIds = array_values(array_unique(array_filter(array_map('intval', $affIds))));

                $rtIds[] = (int) $realisationTacheId;
                $rtIds = array_values(array_unique(array_filter(array_map('intval', $rtIds))));

                $found = false;
                foreach ($apprenants as $idx => $entry) {
                    if ((int) ($entry['id'] ?? 0) === $apprenantId && $apprenantId > 0) {
                        $apprenants[$idx]['nom'] = $cleanNom;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $apprenants[] = ['id' => $apprenantId, 'nom' => $cleanNom];
                }

                $count = count($apprenants);
                $noms = array_values(array_filter(array_map(static fn (array $a): string => (string) ($a['nom'] ?? ''), $apprenants)));
                $commonAffId = count($affIds) === 1 ? $affIds[0] : null;

                if ($count <= 1) {
                    $title = __("Besoin d'aide : :titre", ['titre' => $cleanTitle]);
                    $message = __(':nom a mis la tâche « :titre » en Besoin d’aide.', [
                        'nom' => $noms[0] ?? $cleanNom,
                        'titre' => $cleanTitle,
                    ]);
                    $link = self::realisationTacheLink($realisationTacheId);
                } else {
                    $title = __("Besoin d'aide (:count apprenants) : :titre", [
                        'count' => $count,
                        'titre' => $cleanTitle,
                    ]);
                    $nomsText = $count === 2
                        ? ($noms[0] . ' et ' . $noms[1])
                        : ($noms[0] . ', ' . $noms[1] . ' et ' . ($count - 2) . ' autre(s)');
                    $message = __(':noms ont mis la tâche « :titre » en Besoin d’aide.', [
                        'noms' => $nomsText,
                        'titre' => $cleanTitle,
                    ]);
                    $link = \Illuminate\Support\Facades\Route::has('realisationTaches.index')
                        ? route('realisationTaches.index', [
                            'filters' => array_filter([
                                'RealisationProjet.Affectation_projet_id' => $commonAffId,
                                'tache_id' => $tacheId,
                                'etatRealisationTache.WorkflowTache.Code' => 'BESOIN_AIDE',
                            ], static fn ($v) => $v !== null),
                        ])
                        : '/admin/PkgRealisationTache/realisationTaches';
                }

                $nextData = array_merge($rawData, [
                    'lien' => $link,
                    'tache_id' => $tacheId,
                    'affectation_projet_id' => $commonAffId,
                    'affectation_projet_ids' => $affIds,
                    'realisationTache' => $realisationTacheId,
                    'realisation_tache_ids' => $rtIds,
                    'apprenants' => $apprenants,
                    'besoin_aide_count' => $count,
                ]);

                $fill = [
                    'title' => $title,
                    'message' => $message,
                    'data' => $nextData,
                    'sent_at' => now(),
                ];
                if ($this->hasSoundColumns()) {
                    $fill['priority'] = self::PRIORITY_HIGH;
                    $fill['is_sound_alert'] = true;
                }

                $existing->forceFill($fill)->save();
                self::bumpUserFeedVersion((int) $trainerUserId);

                return $existing->fresh() ?? $existing;
            }

            $created = $this->sendNotification(
                (int) $trainerUserId,
                __("Besoin d'aide : :titre", ['titre' => $cleanTitle]),
                __(':nom a mis la tâche « :titre » en Besoin d’aide.', [
                    'nom' => $cleanNom,
                    'titre' => $cleanTitle,
                ]),
                [
                    'lien' => self::realisationTacheLink($realisationTacheId),
                    'tache_id' => $tacheId,
                    'affectation_projet_id' => $affectationProjetId,
                    'affectation_projet_ids' => $affectationProjetId ? [$affectationProjetId] : [],
                    'realisationTache' => $realisationTacheId,
                    'realisation_tache_ids' => [$realisationTacheId],
                    'apprenants' => [['id' => $apprenantId, 'nom' => $cleanNom]],
                    'besoin_aide_count' => 1,
                ],
                NotificationType::BESOIN_AIDE->value,
                self::PRIORITY_HIGH,
                true
            );

            return $created instanceof Notification ? $created : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Marque comme lues les notifications de chat associées à une tâche lorsque l'apprenant ouvre le fil.
     */
    public function markTaskChatNotificationsRead(?int $userId, int $realisationTacheId): int
    {
        if (!$userId || $userId <= 0 || $realisationTacheId <= 0) {
            return 0;
        }

        try {
            $matchingIds = $this->newQuery()
                ->where('user_id', (int) $userId)
                ->where('is_read', false)
                ->where('type', NotificationType::COMMENTAIRE_TACHE->value)
                ->get(['id', 'data'])
                ->filter(static fn (Notification $n): bool => (int) ($n->data['realisationTache'] ?? 0) === $realisationTacheId)
                ->pluck('id')
                ->all();

            if (empty($matchingIds)) {
                return 0;
            }

            $updated = $this->newQuery()
                ->whereIn('id', $matchingIds)
                ->update(['is_read' => true]);

            if ($updated > 0) {
                self::bumpUserFeedVersion((int) $userId);
            }

            return $updated;
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Envoie une notification liée à un modèle pour ouvrir directement la fiche concernée.
     */
    public function sendNotificationToReadData(
        string $modelName,
        int|string $modelId,
        int $userId,
        ?string $title = null,
        ?string $message = null,
        ?string $type = null,
        string $priority = self::PRIORITY_NORMAL,
        ?bool $isSoundAlert = null
    ) {
        if (empty($title)) {
            $title = 'Notification liée à ' . Str::headline($modelName);
        }

        if (empty($message)) {
            $message = 'Une action a été réalisée sur ' . Str::lower(Str::headline($modelName)) . '.';
        }

        $routeName = Str::camel(Str::plural($modelName)) . '.index';
        $contextKey = Str::camel($modelName) . '.index';

        $data = [
            'lien' => route($routeName, [
                'contextKey' => $contextKey,
                'action' => 'edit',
                'id' => $modelId,
            ]),
            Str::camel($modelName) => $modelId,
        ];

        return $this->sendNotification(
            $userId,
            $title,
            $message,
            $data,
            $type,
            $priority,
            $isSoundAlert
        );
    }

    /**
     * Marque une notification comme lue.
     */
    public function markAsRead(int $notificationId): void
    {
        $notification = $this->find($notificationId);
        if ($notification && !$notification->is_read) {
            $notification->update(['is_read' => true]);
        }
    }

    /**
     * Marque toutes les notifications non lues d'un utilisateur comme lues.
     */
    public function markAllAsReadForUser(int $userId): void
    {
        $updated = $this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($updated > 0) {
            self::bumpUserFeedVersion($userId);
        }
    }

    /**
     * Récupère les notifications non lues pour un utilisateur.
     */
    public function getUnreadNotifications(int $userId, int $limit = 10)
    {
        return $this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Compte les notifications non lues pour un utilisateur.
     */
    public function countUnreadNotifications(int $userId): int
    {
        return $this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Retourne le mode sonore personnel choisi par l'utilisateur (`all`, `priority_only`, `muted`).
     */
    public function getUserSoundMode(User $user): string
    {
        try {
            $mode = app(UserPackageParametreService::class)->getParametre(
                (int) $user->id,
                self::PARAM_PACKAGE,
                self::PARAM_SOUND_MODE,
                self::SOUND_MODE_ALL
            );

            return in_array($mode, self::VALID_SOUND_MODES, true) ? (string) $mode : self::SOUND_MODE_ALL;
        } catch (\Throwable) {
            return self::SOUND_MODE_ALL;
        }
    }

    /**
     * Enregistre le mode sonore personnel d'un utilisateur dans `user_package_parametres`.
     */
    public function setUserSoundMode(User $user, string $mode): string
    {
        $safeMode = in_array($mode, self::VALID_SOUND_MODES, true) ? $mode : self::SOUND_MODE_ALL;

        app(UserPackageParametreService::class)->setParametres(
            (int) $user->id,
            self::PARAM_PACKAGE,
            [self::PARAM_SOUND_MODE => $safeMode]
        );

        self::bumpUserFeedVersion((int) $user->id);

        return $safeMode;
    }

    /**
     * Normalise le volume sonore entre 0 et 100.
     */
    public function normalizeSoundVolume(mixed $volume): int
    {
        if (!is_numeric($volume)) {
            return self::DEFAULT_SOUND_VOLUME;
        }

        return max(0, min(100, (int) round((float) $volume)));
    }

    /**
     * Retourne le volume sonore personnel (0 à 100, défaut 100).
     */
    public function getUserSoundVolume(User $user): int
    {
        try {
            $raw = app(UserPackageParametreService::class)->getParametre(
                (int) $user->id,
                self::PARAM_PACKAGE,
                self::PARAM_SOUND_VOLUME,
                self::DEFAULT_SOUND_VOLUME
            );

            return $this->normalizeSoundVolume($raw);
        } catch (\Throwable) {
            return self::DEFAULT_SOUND_VOLUME;
        }
    }

    /**
     * Enregistre le volume sonore personnel (0 à 100) dans `user_package_parametres`.
     */
    public function setUserSoundVolume(User $user, int $volume): int
    {
        $safeVolume = $this->normalizeSoundVolume($volume);

        app(UserPackageParametreService::class)->setParametres(
            (int) $user->id,
            self::PARAM_PACKAGE,
            [self::PARAM_SOUND_VOLUME => $safeVolume]
        );

        self::bumpUserFeedVersion((int) $user->id);

        return $safeVolume;
    }

    /**
     * Retourne le jeton de version léger du flux utilisateur + mute groupe.
     */
    public function getFeedVersionToken(int $userId): string
    {
        if ($userId <= 0) {
            return '0-0';
        }

        try {
            $userVer = (int) Cache::get(self::CACHE_USER_FEED_VERSION_PREFIX . $userId, 1);
            $groupVer = (int) Cache::get(self::CACHE_GROUP_SOUND_VERSION_KEY, 1);

            return "{$userVer}-{$groupVer}";
        } catch (\Throwable) {
            return '0-0';
        }
    }

    /**
     * Incrémente la version de flux d'un utilisateur pour invalider les polls sans changement.
     */
    public static function bumpUserFeedVersion(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        try {
            $key = self::CACHE_USER_FEED_VERSION_PREFIX . $userId;
            Cache::forever($key, (int) Cache::get($key, 1) + 1);
        } catch (\Throwable) {
            // Ne jamais bloquer une écriture métier si le cache est indisponible.
        }
    }

    /**
     * Incrémente la version globale du mute groupe formateur.
     */
    public static function bumpGroupSoundVersion(): void
    {
        try {
            Cache::forever(
                self::CACHE_GROUP_SOUND_VERSION_KEY,
                (int) Cache::get(self::CACHE_GROUP_SOUND_VERSION_KEY, 1) + 1
            );
        } catch (\Throwable) {
            // Ne jamais bloquer une écriture métier si le cache est indisponible.
        }
    }

    /**
     * Résout l'état sonore effectif de l'utilisateur en combinant sa préférence personnelle
     * et l'éventuel mute collectif activé par le formateur sur son groupe.
     *
     * @return array<string, mixed>
     */
    public function resolveSoundStateForUser(User $user): array
    {
        $userMode = $this->getUserSoundMode($user);
        $userVolume = $this->getUserSoundVolume($user);
        $trainerState = app(GroupeDashboardConfigService::class)->resolveNotificationSoundStateForApprenant($user);
        $mutedByTrainer = (bool) ($trainerState['muted_by_trainer'] ?? false);
        $effectiveMode = $mutedByTrainer ? self::SOUND_MODE_MUTED : $userMode;

        return [
            'user_mode' => $userMode,
            'effective_mode' => $effectiveMode,
            'sound_volume' => $userVolume,
            'user_muted' => $userMode === self::SOUND_MODE_MUTED,
            'muted_by_trainer' => $mutedByTrainer,
            'effective_muted' => $effectiveMode === self::SOUND_MODE_MUTED,
            'trainer_name' => $trainerState['trainer_name'] ?? null,
            'groupe_label' => $trainerState['groupe_label'] ?? null,
            'muted_at_human' => $trainerState['muted_at_human'] ?? null,
        ];
    }

    /**
     * Retourne les données du flux de notifications pour la barre supérieure ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function getTopbarFeedForUser(User $user, int $limit = 8): array
    {
        $userId = (int) $user->id;
        $unreadCount = $this->countUnreadNotifications($userId);
        $latestUnreadId = (int) ($this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->max('id') ?? 0);

        $rows = $this->newQuery()
            ->where('user_id', $userId)
            ->orderBy('is_read')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $items = $rows->map(function ($item): array {
            $serialized = $this->serializeItem($item);
            $typeEnum = is_string($item->type) ? NotificationType::tryFrom($item->type) : null;
            $plainMessage = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($item->message ?? ''))) ?? '');

            return [
                'id' => (int) $item->id,
                'title' => (string) ($item->title ?? ''),
                'message_excerpt' => Str::limit($plainMessage, 110),
                'type' => $item->type ? (string) $item->type : null,
                'type_label' => $typeEnum?->label(),
                'priority' => $serialized['priority'],
                'is_sound_alert' => (bool) $serialized['is_sound_alert'],
                'is_priority' => (bool) $serialized['is_priority'],
                'is_read' => (bool) $item->is_read,
                'data_lien' => $serialized['data_lien'],
                'sent_at_human' => $serialized['sent_at_human']
                    ?? ($item->created_at ? $item->created_at->diffForHumans() : null),
            ];
        })->values()->all();

        return [
            'changed' => true,
            'v' => $this->getFeedVersionToken($userId),
            'items' => $items,
            'unread_count' => $unreadCount,
            'latest_unread_id' => $latestUnreadId,
            'sound_state' => $this->resolveSoundStateForUser($user),
        ];
    }
}
